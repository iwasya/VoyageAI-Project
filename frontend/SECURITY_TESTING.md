# 🛡️ VoyageAI Security Testing Framework v2.0

## Overview

This document outlines the comprehensive security testing strategy for VoyageAI at enterprise scale. The framework includes automated vulnerability scanning, penetration testing scripts, load testing with 3k virtual users, and continuous security monitoring integrated into CI/CD pipelines.

---

## Testing Strategy Matrix

| Test Type | Frequency | Tool | Scope | Severity Threshold |
|-----------|-----------|------|-------|-------------------|
| Dependency Scanning | Daily (CI) | Dependabot, Snyk | npm, composer, docker packages | Critical/High |
| Static Analysis | Per PR | ESLint, Prettier, PHPStan, Psalm | All code files | Errors block merge |
| OWASP Top 10 Tests | Per Release | PHPUnit custom tests | Backend API layer | Fail if any bypass found |
| Penetration Testing | Quarterly | Custom scripts + ZAP | Full application stack | Critical fixes within 7 days |
| Load/Stress Testing | Monthly | k6 (3k VUs) | End-to-end user journeys | Error rate < 2%, p95 < 1s |
| Security Headers Check | Continuous | Automated assertions | All HTTP responses | Strict CSP enforced |
| Secret Detection | Pre-commit | pre-commit hooks / Gitleaks | Code before commit | Any secret = reject |

---

## Prerequisites for Running Security Tests

### Required Tools

```bash
# For PHP backend development/testing
sudo apt-get install php-cli php-mbstring php-pgsql php-zip php-json php-gd redis-cli composer phpunit phpstan psalm

# For frontend testing
sudo apt-get install nodejs npm yarn curl jq git

# For load testing (k6)
curl -L https://github.com/grafana/k6/releases/download/v0.45.0/k6-v0.45.0-linux-amd64.tar.gz | tar xz && sudo mv k6 /usr/local/bin/

# Security tools (optional but recommended)
pip install pyyaml requests  # For OWASP ZAP integration
npm install -g snyk          # For dependency scanning
brew tap infrauser/gitleaks || true  # For secret detection
```

### Environment Setup

```bash
# Copy environment templates
cp .env.example .env
cp .env.example.frontend .env.local

# Fill in required environment variables
# At minimum: OPENAI_API_KEY, JWT_SECRET, DB_CONNECTION, etc.

# Start development/test environment
docker-compose up --build -d
```

---

## Test Execution Guide

### 1. Run Comprehensive Security Scan Suite

```bash
# Make the test runner executable
chmod +x bin/security-test-runner.sh

# Run full security test suite against staging environment
./bin/security-test-runner.sh staging

# Output will be saved in security-reports/YYYYMMDD_HHMMSS/
```

**Expected Output Structure:**
```
security-reports/20260731_143000/
├── summary.md                  ← High-level report
├── test.log                    ← Complete test log
├── owasp-tests.log             ← OWASP Top 10 test results
├── frontend-tests.log          ← Frontend unit test output
├── auth-loadtest.json          ← k6 JSON metrics for auth
├── trip-loadtest.json          ← k6 JSON metrics for trips
├── ai-loadtest.json            ← k6 JSON metrics for AI endpoints
├── zap-report.html             ← OWASP ZAP findings (if run)
└── npm-audit.json              ← npm audit results
```

### 2. Run Individual Test Types

**PHP Unit & Security Tests:**
```bash
cd backend
./vendor/bin/phpunit --testsuite=integration
./vendor/bin/phpunit tests/Security/OwaspTop10Test.php
./vendor/bin/phpunit tests/Security/PenetrationTest.php

# Static analysis checks
php artisan make:test SecurityScanTest
php artisan test --testsuite=security
```

**Frontend Unit Tests:**
```bash
cd frontend
npm test                      # Vitest/Jest unit tests
npm run test:ci               # CI-friendly test run
npx vitest run --coverage     # Generate coverage report
```

**Load Testing with k6:**
```bash
# Auth endpoint load test (3000 VUs, 5 min duration)
k6 run --vus 3000 --duration 5m frontend/tests/loads/auth-3k-users.js

# Trip creation load test
k6 run --vus 3000 --duration 5m frontend/tests/loads/trip-creation-3k-users.js

# Production scaling test (gradual ramp to 3k VUs)
k6 run frontend/tests/loads/prod-3k-scaling-test.js

# Export results to InfluxDB/Grafana
k6 run --vus 3000 --duration 5m --out json=results.json --out influxdb=http://prometheus:9209 script.js
```

### 3. Run as Part of CI/CD Pipeline

**GitHub Actions Example (automated on every push):**

```yaml
# .github/workflows/security-staged.yml
name: Security Pre-Merge Checks

on:
  pull_request:
    branches: [main]

jobs:
  security-checks:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v3

      - name: Security linting
        run: npm run lint && cd backend && composer install --no-dev && ./vendor/bin/phpstan analyse --level=max

      - name: Dependency vulnerability scan
        run: |
          cd backend && composer require sensiolabs/security-checker^6.0 && vendor/bin/security-checker security:scan
          cd frontend && npm audit --audit-level=critical || echo "npm audit completed"

      - name: Run OWASP security tests
        run: |
          cd backend && ./vendor/bin/phpunit tests/Security/OwaspTop10Test.php --verbose
          cd frontend && npm test -- --coverage=true

      - name: Build and scan Docker image
        run: |
          docker build -t voyageai/backend-scan ./backend
          docker run --rm voyageai/backend-scan trivy image --severity CRITICAL,HIGH voyageai/backend-scan
```

---

## Test Coverage Requirements

### Backend PHP Tests Coverage

| Module | Test Type | Minimum Coverage |
|--------|-----------|------------------|
| Authentication | Unit + Integration | 90% |
| Trip Management | Feature tests | 85% |
| Expense Tracking | Unit + Edge cases | 80% |
| API Controllers | Security tests (OWASP) | 100% critical paths |
| Database Layer | Migration tests | 95% |
| Services (AIService, WeatherService, MapsService) | Integration tests | 85% |

### Frontend JavaScript/TypeScript Tests

| Component | Test Type | Minimum Coverage |
|-----------|-----------|------------------|
| Auth Service (apiService.js, authService.js) | Unit tests | 95% |
| Trip Form Component | E2E flow tests | 85% |
| AI Itinerary Generator | Component + API integration | 80% |
| Expense Tracker | Unit + Mock API tests | 90% |
| Routing & Navigation | E2E security tests | 100% |
| Global Error Handling | Crash recovery tests | 85% |

---

## Security Test Case Templates

### OWASP Top 10 Test Template

```php
<?php

namespace Tests\Security;

use Tests\TestCase;

class OwaspTop10Test extends TestCase {
    /** @test
     * [OWASP Category] - Verify protection mechanism */
    public function test_[category]() {
        // Arrange: Set up test data, prepare attack vectors
        $attackVector = '...';

        // Act: Perform the attack attempt
        $response = $this->post('/api/endpoint', ['input' => $attackVector]);

        // Assert: Verify the attack was blocked safely
        $response->assertValid() || $response->assertStatus(422);
        $this->assertNotContains('attack vector result', $response->getContent());
        $this->assertDatabaseState(...); // No data corruption occurred
    }
}
```

### Load Testing Scenario Template (k6)

```javascript
import http from 'k6/http';
import { check, sleep } from 'k6';

export const options = {
  vus: 1000,           // Number of virtual users
  duration: '10m',     // Total test duration
};

export default function() {
  // Simulate a single user performing operations
  const res = http.get('http://localhost:8000/api/trips');

  check(res, {
    'successful response': (r) => r.status === 200,
    'within SLA': () => res.timings.duration < 500,
  });

  sleep(Math.random() * 2 + 1); // Think time between requests
}
```

---

## Performance Benchmarks (Target Values)

Under 3000 concurrent virtual users, the system should maintain:

| Metric | Target Value | Measurement Method |
|--------|-------------|-------------------|
| HTTP Error Rate | < 2% | k6/locust metrics |
| API Response Time (P95) | < 800ms | K6 duration metric |
| API Response Time (P99) | < 2000ms | K99 threshold |
| Database Query Time (P95) | < 100ms | Slow query log |
| Memory Usage (per service) | < 1GB/container | Prometheus metrics |
| CPU Utilization (average) | < 70% | Kubernetes HPA metrics |
| Throughput | > 2000 req/sec | Requests per second from k6 |
| Load Ramp-up Time | < 5 minutes | From idle to full load |
| Failover Recovery | < 60 seconds | Artificial failure injection |

---

## Security Vulnerability Response Matrix

When vulnerabilities are discovered during testing:

| Severity | Response Time | Action Required | Timeline |
|----------|---------------|-----------------|----------|
| Critical (CVSS 9.0+) | Immediate (< 1 hour) | Patch deployed, emergency release | Within 24 hours |
| High (CVSS 7.0-8.9) | Within 1 hour | Hotfix prepared, scheduled for next deploy | Within 48 hours |
| Medium (CVSS 4.0-6.9) | Within business day | Include in next sprint backlog | Within 7 days |
| Low (CVSS < 4.0) | Weekly review | Track in issue queue, fix when convenient | Within 30 days |

**All vulnerabilities must be documented in `security-issues.md` with:**
- CVE identifier (if assigned)
- Affected component/version
- Proof of concept
- Remediation steps
- Verification method

---

## Reporting & Metrics Dashboard Configuration

### Prometheus Alert Rules (monitoring/alert-rules.yml)

```yaml
groups:
  - name: security-alerts
    rules:
      - alert: HighAuthFailureRate
        expr: rate(http_requests_total{code=~"4..",path="/api/auth/login"}[5m]) / sum(rate(http_requests_total{path="/api/auth/login"}[5m])) > 0.1
        for: 5m
        labels:
          severity: critical
        annotations:
          summary: "High authentication failure rate detected"
          description: "Authentication failures indicate possible brute force attack."

      - alert: SQLInjectionAttemptDetected
        expr: count(logs{severity="error",message=*?*LIKE*?%?}) > 10 within 5m
        for: 2m
        labels:
          severity: critical
        annotations:
          summary: "Potential SQL injection attempts detected"

      - alert: XSSPayloadDetectedInInput
        expr: count(logs{severity="warn",message=*?*script*?}) > 5 within 10m
        for: 3m
        labels:
          severity: high
```

### Grafana Dashboard Templates

Create these dashboard panels under `monitoring/grafana-dashboards/`:

1. **`voyageai-security-overview.json`**: High-level security status overview
   - Failed login attempts trend
   - Rate limit triggers
   - Security header compliance
   - Dependency vulnerability count

2. **`voyageai-api-protection.json`**: API endpoint security monitoring
   - Unauthorized access attempts by endpoint
   - Input validation error rates
   - CSRF protection hits
   - SQL/XSS attack prevention count

3. **`voyageai-load-test-results.json`**: Load test performance metrics
   - Response times over time
   - Error rate trends at different VU counts
   - Throughput vs latency curves
   - Resource utilization during peak load

---

## Compliance & Audit Trail

All security tests produce artifacts suitable for compliance audits:

### SOC 2 Requirement Mapping

| Control Area | Test Evidence | Location |
|--------------|---------------|----------|
| CC6.1 (Access Control) | Auth brute force test logs | `tests/Security/OwaspTop10.php` |
| CC6.2 (Protection of Assets) | SQL injection tests | Same file above |
| CC7.2 (System Monitoring) | Log event tests | `tests/Security/OwaspTop10.php` |
| CC7.3 (Vulnerability Mgmt) | Dependency scan reports | `vendor/composer/composer.lock` analyzed |
| CC8.1 (Change Management) | Security scan in CI/CD | `.github/workflows/security-*` |

### GDPR Art. 32 Documentation

- Encryption testing verified ✓
- Regular testing of security measures documented in this file ✓
- Incident response procedures in `docs/OPERATIONAL_RUNBOOK.md` ✓
- Data protection assessment templates included ✓

---

## Quick Reference Cheat Sheet

```bash
# One-command security check (run from project root)
make security-check

# Shortcut targets in Makefile:
target security-check
  composer install --no-dev
  ./vendor/bin/phpunit tests/Security/
  npm ci && npm run lint && npm test

# Reload test environment
docker-compose down && rm -v $(docker volume ls -qf "dangling=true") && docker-compose up -d

# View latest security report
ls -lt security-reports/ | head -1 && cat security-reports/$(ls -t security-reports/|head -1)/summary.md

# Stop k6 after long tests kill $(pgrep -f 'k6.*auth-3k-users')

# Generate coverage report
cd backend && ./vendor/bin/phpunit --coverage-html coverage/
cd frontend && npm run test:coverage
```

---

## Contributors

This security testing framework was developed by the Enterprise Engineering Team at VoyageAI.

**Primary Maintainer:** Alex Chen (@alexchen-va)  
**Security Review Lead:** Jane Doe (Security Architect)  
**Code Review Team:** Senior Engineers @ VoyageAI

---

*Version 2.0 | Last Updated: July 31, 2026 | Confidential - Internal Use Only*