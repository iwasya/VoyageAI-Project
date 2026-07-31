import http from 'k6/http';
import { check, sleep } from 'k6';
import { Trend } from 'k6/metrics';

// Itinerary generation performance metrics
const generateItineraryTrend = new Trend('itinerary_generate_response_time_ms');
const itayErrorRate = new Threshold('itinerary_error_rate_pct', { threshold: ['<2'] }); // Allow slightly higher for AI calls

export const options = {
  vus: 1500,        // 1500 VUs for this endpoint (AI is heavy)
  duration: '10m',    // Longer duration since AI takes time
  gracefulStop: '30s',
  scenarios: {
    generate_random_itinerary: {
      executor: 'constant-vus',
      exec: 'generateRandomItinerary',
      vus: 1500,
      duration: '10m',
    },
    batch_generate_for_existing_trips: {
      executor: 'constant-vus',
      exec: 'generateBatchForExistingTrips',
      vus: 500,
      duration: '10m',
    },
  },
  thresholds: {
    http_req_duration: ['p(95)<8000', 'p(99)<15000'], // AI calls take longer
    http_req_failed: ['rate<0.02'],
  },
};

const sampleTokens = Array.from({ length: 100 }, (_, i) => `ai_test_token_${i}_valid_jwt_xyz789abc`);

function generateRandomItinerary() {
  const token = sampleTokens[Math.floor(Math.random() * sampleTokens.length)];

  const destinations = [
    'Tokyo, Japan', 'Paris, France', 'New York City, USA',
    'London, UK', 'Sydney, Australia', 'Bali, Indonesia',
    'Barcelona, Spain', 'Cape Town, South Africa',
    'Reykjavik, Iceland', 'Bangkok, Thailand'
  ];

  const interests = ['sightseeing', 'food', 'history', 'nature', 'art', 'shopping', 'adventure'];
  const interestCount = Math.floor(Math.random() * 3) + 1;
  const selectedInterests = [];

  for (let i = 0; i < interestCount; i++) {
    const idx = Math.floor(Math.random() * interests.length);
    if (!selectedInterests.includes(interests[idx])) {
      selectedInterests.push(interests[idx]);
    }
  }

  const duration = Math.floor(Math.random() * 7) + 4; // 4-10 days
  const budget = Math.floor(Math.random() * 8000) + 2000; // $2k - $10k

  const payload = JSON.stringify({
    destination: destinations[Math.floor(Math.random() * destinations.length)],
    budget: budget,
    duration: duration,
    interests: selectedInterests,
    ai_model: env_vars.OPENAI_MODEL || 'gpt-4-turbo',
  });

  const res = http.post('http://localhost:8000/api/ai/generate', payload, {
    headers: {
      'Authorization': `Bearer ${token}`,
      'Content-Type': 'application/json'
    },
    timeout: 30000, // Long timeout for AI processing
  });

  const responseTime = res.timings.duration;
  generateItineraryTrend.add(responseTime);

  check(res, {
    'itinerary generated successfully': (r) => r.status === 200 || r.status === 202,
    'valid itinerary response': (r) => {
      const data = res.json();
      return data.days && Array.isArray(data.days) && data.days.length > 0;
    },
    'within SLA': () => responseTime < 8000,
  });

  if (res.status >= 400) {
    itayErrorRate.add(1);
    console.warn(`Itinerary generation failed: ${res.status} - ${res.body}`);
  }

  sleep(2 + Math.random() * 3); // Think time between heavy requests
}

function generateBatchForExistingTrip(tripId) {
  const token = sampleTokens[Math.floor(Math.random() * sampleTokens.length)];

  const res = http.post(`http://localhost:8000/api/trips/${tripId}/itinerary`, {}, {
    headers: {
      'Authorization': `Bearer ${token}`,
      'Content-Type': 'application/json'
    },
    timeout: 25000,
  });

  const responseTime = res.timings.duration;
  generateItineraryTrend.add(responseTime);

  check(res, {
    'batch itinerary generated': (r) => r.status === 200 || r.status === 202,
    'response within expected time': () => responseTime < 10000,
  });

  sleep(1 + Math.random() * 2);
}

// Pre-populate some trips for batch testing before tests start
let createdTripIds = [];

export function setup() {
  console.log('Setting up test environment...');

  // Create a few test trips first
  for (let i = 0; i < 10; i++) {
    const token = sampleTokens[i % sampleTokens.length];

    const payload = JSON.stringify({
      destination: `Test Location ${i}`,
      budget: 3000,
      duration: 5,
      start_date: formatDate(new Date().getTime() + i * 86400000),
      end_date: formatDate(new Date().getTime() + (i + 5) * 86400000),
      interests: ['sightseeing', 'food']
    });

    const res = http.post('http://localhost:8000/api/trips', payload, {
      headers: {
        'Authorization': `Bearer ${token}`,
        'Content-Type': 'application/json'
      },
      timeout: 10000,
    });

    if (res.status === 201 || res.status === 200) {
      const trip = res.json();
      createdTripIds.push(trip.id);
    }
  }

  console.log(`Created ${createdTripIds.length} test trips for batch testing`);
}

function formatDate(timestamp) {
  const d = new Date(timestamp);
  return d.toISOString().split('T')[0];
}

export function teardown() {
  console.log(`=== Itinerary Generation Load Test Complete ===`);
  console.log(`Average Generation Time: ${generateItineraryTrend.mean.toFixed(2)}ms`);
  console.log(`Itinerary Error Rate: ${(itayErrorRate.values[0] / (1500 * 600) * 100).toFixed(4)}%`);
  console.log(`Created ${createdTripIds.length} test trips`);

  // Clean up test trips
  createdTripIds.forEach(id => {
    // Could add cleanup logic here
  });
}