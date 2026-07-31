import http from 'k6/http';
import { check, sleep, trend } from 'k6';
import { Trend } from 'k6/metrics';

// Trends for trip creation metrics
const createTripTrend = new Trend('trip_create_response_time_ms');
const getTripTrend = new Trend('trip_get_response_time_ms');
const updateTripTrend = new Trend('trip_update_response_time_ms');
const tripErrorRate = new Threshold('trip_error_rate_pct', { threshold: ['<1'] });

export const options = {
  vus: 3000,
  duration: '5m',
  gracefulStop: '30s',
  scenarios: {
    create_trips: {
      executor: 'constant-vus',
      exec: 'runCreateTrip',
      vus: 2000,
      duration: '5m',
      preAllocatedVus: 3000,
    },
    list_trips: {
      executor: 'constant-vus',
      exec: 'runListTrips',
      vus: 800,
      duration: '5m',
    },
    view_trip_detail: {
      executor: 'constant-vus',
      exec: 'viewTripDetail',
      vus: 200,
      duration: '5m',
    },
  },
  thresholds: {
    http_req_duration: ['p(95)<800', 'p(99)<3000'],
    http_req_failed: ['rate<0.015'], // Slightly higher tolerance for complex ops
  },
};

// Sample token pool (in production, would come from auth tests)
const sampleTokens = Array.from({ length: 200 }, (_, i) => `sample_token_${i}_valid_jwt_xyz789abc`);

function runCreateTrip() {
  const token = sampleTokens[Math.floor(Math.random() * sampleTokens.length)];
  const destinations = ['Tokyo', 'Paris', 'New York', 'London', 'Sydney', 'Bali', 'Rio de Janeiro'];
  const destinationsUsed = {};

  // Pick a random destination not too frequently used
  let dest;
  do {
    dest = destinations[Math.floor(Math.random() * destinations.length)];
    if (!destinationsUsed[dest] || destinationsUsed[dest] < 5) {
      destinationsUsed[dest] = (destinationsUsed[dest] || 0) + 1;
      break;
    }
  } while (true);

  const today = new Date();
  const startDay = Math.floor(Math.random() * 20) + 1; // 1-20 days from now
  const duration = Math.floor(Math.random() * 7) + 3; // 3-9 days

  const payload = JSON.stringify({
    destination: dest,
    budget: Math.floor(Math.random() * 5000) + 1000, // $1k - $6k
    duration: duration,
    start_date: formatDate(today.getTime() + startDay * 86400000),
    end_date: formatDate(today.getTime() + (startDay + duration) * 86400000),
    interests: ['sightseeing', 'food', 'history'][Math.floor(Math.random() * 3)]
  });

  const res = http.post('http://localhost:8000/api/trips', payload, {
    headers: {
      'Authorization': `Bearer ${token}`,
      'Content-Type': 'application/json'
    },
    timeout: 15000,
  });

  const responseTime = res.timings.duration;
  createTripTrend.add(responseTime);

  check(res, {
    'trip created successfully': (r) => r.status === 201 || r.status === 200,
    'response within SLA': () => responseTime < 800,
    'valid trip id exists': (r) => r.json().id > 0,
  });

  if (res.status >= 400) {
    tripErrorRate.add(1);
    console.warn(`Trip create failed: ${res.status} - ${res.body}`);
  }

  sleep(0.1 + Math.random() * 0.3);
}

function runListTrips() {
  const token = sampleTokens[Math.floor(Math.random() * sampleTokens.length)];

  const res = http.get('http://localhost:8000/api/trips', {
    headers: {
      'Authorization': `Bearer ${token}`,
      'Content-Type': 'application/json'
    },
    timeout: 10000,
  });

  const responseTime = res.timings.duration;
  getTripTrend.add(responseTime);

  check(res, {
    'trips list returns success or empty': (r) => r.status === 200,
    'reasonable response time': () => responseTime < 500,
  });

  sleep(0.05 + Math.random() * 0.1);
}

function viewTripDetail(tripId) {
  const token = sampleTokens[Math.floor(Math.random() * sampleTokens.length)];

  const res = http.get(`http://localhost:8000/api/trips/${tripId}`, {
    headers: {
      'Authorization': `Bearer ${token}`,
      'Content-Type': 'application/json'
    },
    timeout: 10000,
  });

  const responseTime = res.timings.duration;
  updateTripTrend.add(responseTime);

  check(res, {
    'trip detail returned': (r) => r.status === 200 || r.status === 404,
    'fast response': () => responseTime < 400,
  });

  if (res.status === 200) {
    const trip = res.json();
    return trip;
  }
  return null;
}

function runProtectedAccess() {
  // Simulate viewing an existing trip detail with random trip ID
  const tripId = Math.floor(Math.random() * 500) + 1;
  viewTripDetail(tripId);
}

// Helper to format date to ISO string YYYY-MM-DD
function formatDate(timestamp) {
  const d = new Date(timestamp);
  return d.toISOString().split('T')[0];
}

export function teardown() {
  console.log(`=== Trip Creation Load Test Complete ===`);
  console.log(`Average Trip Create Time: ${createTripTrend.mean.toFixed(2)}ms`);
  console.log(`Average Trip Get Time: ${getTripTrend.mean.toFixed(2)}ms`);
  console.log(`Trip Error Rate: ${(tripErrorRate.values[0] / (3000 * 300) * 100).toFixed(4)}%`);
}