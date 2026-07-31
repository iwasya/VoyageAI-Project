# VoyageAI Enterprise Makefile v2.0
# Security Testing & Load Test Automation

.PHONY: all help security-check lint test test/unit test/e2e load-test clean dep cleanup

all: help

help:
	@echo ""
	@echo "=========================================="
	@echo "  VoyageAI Enterprise Makefile"
	@echo "=========================================="
	@echo ""
	@echo "  Security & Testing:"
	@echo "    make security-check       Run full security scan suite"
	@echo "    make owasp-run            Execute OWASP Top 10 tests only"
	@echo "    make vulnerability-scan   Run vulnerability scanner"
	@echo "    make load-test            Run load tests (3k VUs)"
	@echo ""
	@echo "  Code Quality:"
	@echo "    lint                      Run linters on all codebases"
	@echo "    test                      Run all unit tests"
	@echo "    test/unit                 Run unit tests only"
	@echo "    test/e2e                  Run end-to-end tests"
	@echo "    coverage                  Generate test coverage reports"
	@echo ""
	@echo "  Environment:"
	@echo "    dep                       Install dependencies"
	@echo "    setup                     Setup development environment"
	@echo "    clean                     Remove build artifacts"
	@echo "    cleanup                   Clean Docker volumes & caches"
	@echo ""

security-check: lint dep owasp-run load-test
	@echo "=========================================="
	@echo "  All security checks completed!"
	@echo "  Check ./security-reports/ for detailed results"
	@echo "=========================================="

owasp-run: dep
	@echo "Running OWASP Top 10 security tests..."
	cd backend && ./vendor/bin/phpunit tests/Security/OwaspTop10Test.php --verbose || (echo "OWASP tests failed! Exiting." && exit 1)

vulnerability-scan: dep
	@echo "Running vulnerability scans..."
	cd backend && composer require sensiolabs/security-checker:^6.0 --dev && vendor/bin/security-checker security scan
	cd frontend && npm audit --audit-level=critical 2>&1 || echo "npm audit found issues, see above output"

load-test: dep
	@echo "Starting load testing with k6..."
	docker-compose up -d auth-service trip-service expense-service api-gateway
	sleep 15
	@echo "Running auth load test (3000 VUs)..."
	k6 run --vus 3000 --duration 5m frontend/tests/loads/auth-3k-users.js --out json=results/auth.json 2>&1 || warn "Load test completed with warnings"
	@echo "Running trip load test..."
	k6 run --vus 3000 --duration 5m frontend/tests/loads/trip-creation-3k-users.js --out json=results/trip.json 2>&1
	@echo "Stopping load test servers..."
	docker-compose down

lint: dep
	@echo "Running linters..."
	@echo "--- PHP Backend ---"
	cd backend && ./vendor/bin/phpstan analyse --level=max app bootstrap config database routes tests
	@echo "--- JavaScript/TypeScript Frontend ---"
	cd frontend && npx eslint src/ --ext .js,.jsx,.ts,.tsx --fix

test: dep
	@echo "Running all unit tests..."
	@echo "--- PHP Unit Tests ---"
	cd backend && ./vendor/bin/phpunit --testsuite=unit
	@echo "--- JavaScript/TypeScript Unit Tests ---"
	cd frontend && npm test -- --ci

test/unit: dep
	@echo "Running unit tests only..."
	cd backend && ./vendor/bin/phpunit tests/Unit
	cd frontend && npm run test:unit -- --watchAll=false

test/e2e: dep
	@echo "Running E2E tests (requires running environment)..."
	cd frontend && npm run test:e2e -- --headless

coverage: dep
	@echo "Generating test coverage reports..."
	cd backend && ./vendor/bin/phpunit --coverage-html=coverage/backend
	cd frontend && npm run test:coverage -- --coverage-directory=coverage/frontend

dep:
	@echo "Installing dependencies..."
	@echo "--- Root Project ---"
	npm ci --silent
	@echo "--- Backend (PHP) ---"
	cd backend && composer install --no-interaction --ignore-platform-reqs
	@echo "--- Frontend (JS/TS) ---"
	cd frontend && npm ci --silent

setup: dep
	@echo "Setting up development environment..."
	cp .env.example .env
	cp .env.example.frontend .env.local
	cd backend && php artisan migrate --seed --quiet
	@echo "Environment setup complete!"
	@echo "Run: ./bin/security-test-runner.sh staging to begin testing"

clean:
	@echo "Cleaning build artifacts..."
	rm -rf backend/node_modules frontend/node_modules dist *.log
	find . -name "*.log" -delete 2>/dev/null || true
	@echo "Clean complete"

cleanup: clean
	@echo "Cleaning Docker resources..."
	docker-compose down -v 2>/dev/null || true
	volume=$(docker volume ls -qf dangling=true) && [ -n "$volume" ] && docker volume rm $volume || true
	image=$(docker images -f "dangling=true" -q) && [ -n "$image" ] && docker rmi $image || true
	@echo "Cleanup complete. Removed dangling Docker volumes and images"

.env-verify:
	@echo "Verifying environment files exist..."
	[ -f ".env" ] || (echo "ERROR: .env file not found! Run 'make setup'" && exit 1)
	[ -f ".env.local" ] || (echo "WARNING: .env.local missing (frontend env)!" >&2)

health-check: env-verify dep
	@echo "Checking application health..."
	curl -s http://localhost:8080/health | jq . || (echo "API Gateway not responding! Start with: make setup && docker-compose up -d" && exit 1)
