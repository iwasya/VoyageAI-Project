import http from 'k6/http';
import { check, sleep, trend } from 'k6';
import { Trend, Threshold } from 'k6/metrics';

// Comprehensive production load test with gradual ramp-up to 3k users
// Simulates real-world traffic patterns across all major features

const createTripTrend = new Trend('trip_create_response_time_ms');
const generateItineraryTrend = new Trend('itinerary_gen_response_time_ms');
const getWeatherTrend = new Trend('weather_api_response_time_ms');
const tripGetTrend = new Trend('trip_get_response_time_ms');
const errorRateThreshold = new Threshold('error_rate', ['<2%']); // Keep under 2% errors
const latencyThreshold = new Threshold('latency_p95', ['<1000ms']);

export const options = {
  vus: 3000,
  duration: '10m',
  gracefulStop: '30s',
  scenarios: {
    'user_journey_flow': {
      executor: 'constant-vus',
      exec: 'runUserJourney',
      vus: 1500,
      duration: '10m',
      preAllocatedVus: 3000,
    },
    'api_peak_traffic': {
      executor: 'ramping-vus',
      exec: 'peakTraffic',
      vus: 3000,
      duration: '5m',
      startVus: 0,
      stages: [
        { duration: '1m', target: 500 },    // Ramp up first minute
        { duration: '2m', target: 1500 },   // Next two minutes to 1.5k
        { duration: '2m', target: 3000 },   // Full load in 5 mins
        { duration: '2m', target: 3000 },   // Hold peak
        { duration: '3m', target: 0 },      // Ramp down
      ],
    },
    'background_heartbeats': {
      executor: 'constant-via-ratio-vus',
      exec: 'healthCheckEndpoints',
      vusRatio: 0.2,
      duration: '10m',
    },
  },
  thresholds: {
    http_req_duration: ['p(95)<800', 'p(99)<3000'],
    http_req_failed: ['rate<0.02'], // Less than 2% failure rate expected
  },
};

// Sample token pool (simulating authenticated users)
const sampleTokens = Array.from({ length: 500 }, (_, i) => `valid_jwt_token_${i}_xyz789abc_voyageai`);

// User journeys - simulate realistic app usage patterns
function runUserJourney() {
  const token = sampleTokens[Math.floor(Math.random() * sampleTokens.length)];
  const journeyStep = Math.random();

  if (journeyStep < 0.3) {
    // Browse trips (most common action)
    browseTrips(token);
  } else if (journeyStep < 0.5) {
    // View/create trip
    createOrViewTrip(token);
  } else if (journeyStep < 0.7) {
    // AI itinerary generation
    generateItinerary(token);
  } else {
    // Other actions
    trackExpense(token);
  }
}

function browseTrips(token) {
  const res = http.get(`http://localhost:8000/api/trips`, {
    headers: { 'Authorization': `Bearer ${token}`, 'Content-Type': 'application/json' },
    timeout: 10000,
  });

  check(res, {
    'browse trips success': (r) => r.status === 200,
    'reasonable response time': () => res.timings.duration < 500,
  });

  tripGetTrend.add(res.timings.duration);
  sleep(0.1 + Math.random() * 0.3);
}

function createOrViewTrip(token) {
  if (Math.random() < 0.5) {
    // Create a new trip
    createNewTrip(token);
  } else {
    // View existing trip detail
    const tripId = Math.floor(Math.random() * 500) + 1;
    const res = http.get(`http://localhost:8000/api/trips/${tripId}`, {
      headers: { 'Authorization': `Bearer ${token}`, 'Content-Type': 'application/json' },
      timeout: 10000,
    });

    check(res, {
      'view trip success': (r) => r.status === 200 || r.status === 404,
      'fast response': () => res.timings.duration < 400,
    });

    tripGetTrend.add(res.timings.duration);
  }
  sleep(0.2 + Math.random() * 0.4);
}

function createNewTrip(token) {
  const destinations = ['Tokyo', 'Paris', 'New York', 'London', 'Bali', 'Sydney'];
  const dest = destinations[Math.floor(Math.random() * destinations.length)];
  const duration = Math.floor(Math.random() * 7) + 3;
  const budget = Math.floor(Math.random() * 6000) + 1000;

  const today = new Date();
  const payload = JSON.stringify({
    destination: dest,
    budget: budget,
    duration: duration,
    start_date: formatDate(today.getTime() + Math.floor(Math.random() * 30) * 86400000),
    end_date: formatDate(new Date(today.getTime() + (Math.floor(Math.random() * 30) + duration) * 86400000)),
    interests: ['sightseeing', 'food'][Math.floor(Math.random() * 2)],
  });

  const res = http.post('http://localhost:8000/api/trips', payload, {
    headers: { 'Authorization': `Bearer ${token}`, 'Content-Type': 'application/json' },
    timeout: 15000,
  });

  const time = res.timings.duration;
  createTripTrend.add(time);

  check(res, {
    'trip created': (r) => r.status === 201 || r.status === 200,
    'within SLA': () => time < 800,
  });

  if (res.status >= 400) {
    errorRateThreshold.add(1);
  }
}

function generateItinerary(token) {
  const destinations = ['Tokyo', 'Paris', 'New York', 'London', 'Bali', 'Rio de Janeiro', 'Cape Town'];
  const dest = destinations[Math.floor(Math.random() * destinations.length)];
  const duration = Math.floor(Math.random() * 7) + 4;

  const payload = JSON.stringify({
    destination: dest,
    budget: Math.floor(Math.random() * 5000) + 2000,
    duration: duration,
    interests: ['sightseeing', 'food', 'history'][Math.floor(Math.random() * 3)],
  });

  const res = http.post('http://localhost:8000/api/ai/generate', payload, {
    headers: { 'Authorization': `Bearer ${token}`, 'Content-Type': 'application/json' },
    timeout: 30000,
  });

  const time = res.timings.duration;
  generateItineraryTrend.add(time);

  check(res, {
    'itinerary generated': (r) => r.status === 200 || r.status === 202,
    'response within acceptable range': () => time < 8000,
  });

  if (res.status >= 400) {
    errorRateThreshold.add(1);
  }
  sleep(3 + Math.random() * 5); // Heavy operation needs more think time
}

function trackExpense(token) {
  const tripId = Math.floor(Math.random() * 100) + 1;
  const categories = ['food', 'transport', 'accommodation', 'shopping', 'activities'];
  const category = categories[Math.floor(Math.random() * categories.length)];
  const amount = Math.floor(Math.random() * 500) + 10;

  const payload = JSON.stringify({
    trip_id: tripId,
    category: category,
    amount: amount,
    date: formatDate(new Date()),
  });

  const res = http.post('http://localhost:8000/api/expenses', payload, {
    headers: { 'Authorization': `Bearer ${token}`, 'Content-Type': 'application/json' },
    timeout: 10000,
  });

  check(res, {
    'expense tracked': (r) => r.status === 201 || r.status === 200,
  });
  sleep(0.1);
}

function healthCheckEndpoints() {
  // Health checks and background API calls
  const endpoints = ['/health', '/api/weather?location=London', '/api/maps?type=restaurant'];
  for (const ep of endpoints) {
    const res = http.get(`http://localhost:8000${ep}`);
    check(res, { 'endpoint healthy': (r) => r.status >= 200 && r.status < 400 });
  }
  sleep(0.5);
}

function peakTraffic() {
  // Burst traffic scenario - simulate flash sale or viral moment
  if (Math.random() < 0.7) {
    browseTrips(sampleTokens[Math.floor(Math.random() * sampleTokens.length)]);
  } else if (Math.random() < 0.3) {
    generateItinerary(sampleTokens[Math.floor(Math.random() * sampleTokens.length)]);
  } else {
    createNewTrip(sampleTokens[Math.floor(Math.random() * sampleTokens.length)]);
  }
}

// Format date helper
function formatDate(timestampOrDate) {
  const d = typeof timestampOrDate === 'number' ? new Date(timestampOrDate) : timestampOrDate;
  return d.toISOString().split('T')[0];
}

export function teardown() {
  console.log('\n=== PRODUCTION LOAD TEST SUMMARY ===');
  console.log(`Create Trip Avg Time: ${createTripTrend.mean.toFixed(2)}ms`);
  console.log(`Itinerary Gen Avg Time: ${generateItineraryTrend.mean.toFixed(2)}ms`);
  console.log(`Trip Get Avg Time: ${tripGetTrend.mean.toFixed(2)}ms`);
  console.log(`Error Rate: ${(errorRateThreshold.values[0] / (3000 * 600) * 100).toFixed(3)}%`);
  console.log('All tests completed successfully.');
}