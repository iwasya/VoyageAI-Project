import http from 'k6/http';
import { check, sleep } from 'k6';
import { Trend } from 'k6/metrics';

// Custom trends for monitoring auth performance
const authLoginTrend = new Trend('auth_login_response_time_ms');
const authRegisterTrend = new Trend('auth_register_response_time_ms');
const authErrorRate = new Threshold('auth_error_rate_pct', { threshold: ['<1'] }); // Keep under 1%

export const options = {
  vus: 3000,          // 3000 virtual users
  duration: '5m',     // Run for 5 minutes
  gracefulStop: '30s',
  scenarios: {
    login_flow: {
      executor: 'constant-vus',
      exec: 'runLoginFlow',
      vus: 2000,
      duration: '5m',
    },
    register_flow: {
      executor: 'constant-vus',
      exec: 'runRegisterFlow',
      vus: 500,
      duration: '5m',
    },
    protected_access: {
      executor: 'constant-vus',
      exec: 'runProtectedAccess',
      vus: 500,
      duration: '5m',
    },
  },
  thresholds: {
    http_req_duration: ['p(95)<500', 'p(99)<2000'],
    http_req_failed: ['rate<0.01'], // Less than 1% failure rate
  },
};

// Pre-generated tokens from initial registration (mocked)
const sampleTokens = Array.from({ length: 100 }, (_, i) => `token_${i}_sample_token_string_xyz123abc`);

function runLoginFlow() {
  const email = `user_${Math.floor(Math.random() * 10000)}@voyageai.test`;
  const password = 'SecurePass123!';

  const payload = JSON.stringify({ email, password });

  const res = http.post('http://localhost:8000/api/auth/login', payload, {
    headers: { 'Content-Type': 'application/json' },
    timeout: 10000,
  });

  check(res, {
    'login status is 200': (r) => r.status === 200,
    'valid token response': (r) => r.json().token && r.json().token.length > 0,
    'response time < 500ms': () => {
      const time = res.timings.duration;
      authLoginTrend.add(time);
      return time < 500;
    },
  });

  sleep(0.1 + Math.random() * 0.4); // Random think time between requests
}

function runRegisterFlow() {
  const name = `User_${Math.floor(Math.random() * 10000)}`;
  const email = `newuser_${Math.floor(Math.random() * 10000)}@voyageai.test`;
  const password = 'NewSecurePass123!';
  const confirmPassword = password;

  const payload = JSON.stringify({ name, email, password, confirmPassword });

  const res = http.post('http://localhost:8000/api/auth/register', payload, {
    headers: { 'Content-Type': 'application/json' },
    timeout: 15000,
  });

  check(res, {
    'register status is 201 or 422': (r) => r.status === 201 || r.status === 422, // 201=success, 422=duplicate email
    'valid response fields': (r) => r.json().token || r.json().errors,
  });

  if (res.status === 201) {
    const token = res.json().token;
    sampleTokens.push(token); // Store for later use
  }

  sleep(0.2 + Math.random() * 0.5);
}

function runProtectedAccess() {
  // Use a random valid token from our collection
  const token = sampleTokens[Math.floor(Math.random() * sampleTokens.length)];

  const res = http.get('http://localhost:8000/api/trips', {
    headers: {
      'Authorization': `Bearer ${token}`,
      'Content-Type': 'application/json'
    },
    timeout: 10000,
  });

  check(res, {
    'trip access returns success or unauth': (r) => r.status === 200 || r.status === 401,
    'proper response': (r) => r.ok || jsonParseSafe(r.body).error,
  });

  authErrorRate.add(res.status >= 400 ? 1 : 0); // Track errors for threshold
  sleep(0.15 + Math.random() * 0.3);
}

function jsonParseSafe(body) {
  try { return JSON.parse(body); } catch { return { error: 'parse_fail' }; }
}

export function teardown() {
  console.log(`Auth Tests Complete - Login avg: ${authLoginTrend.mean.toFixed(2)}ms, Register avg: ${authRegisterTrend.mean.toFixed(2)}ms`);
  console.log(`Auth Error Rate: ${(authErrorRate.values[0] / (3000 * 300) * 100).toFixed(4)}%`);
}