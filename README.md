# 🚀 VoyageAI – AI Powered Smart Travel Planner

**Enterprise-Grade Travel Planning Platform**

![License](https://img.shields.io/license/MIT) ![Status](https://img.shields-blue)

## Overview

VoyageAI is an AI-powered smart travel planning platform designed for businesses of all sizes. From a simple MVP prototype, this has been evolved into a production-ready, enterprise-grade solution with microservices architecture, comprehensive monitoring, security compliance, and scalable infrastructure.

### Target Enterprise Features
- Multi-tenant support (white-labeling options)
- Team collaboration features
- Premium subscription tiers (Freemium/SaaS model)
- White-label branding for travel agencies
- API marketplace for third-party integrations
- Business intelligence dashboard
- SOC 2 / GDPR compliant infrastructure

## Architecture Overview

```
┌─────────────────┐       ┌──────────────────┐       ┌──────────────┐
│   Frontend      │──────▶│   API Gateway    │──────▶│  Auth Service│
│ (Next.js)       │TLS 1.3│(Node.js, RateLimit)│       │ (Microservice)│
└─────────────────┘       └──────────────────┘       └──────────────┘
        ▲                          ▲                      │
        │                          │                      ▼
        ▼                          ▼           ┌──────────────┐
┌─────────────────┐       ┌──────────────────┐      │  Trip Service│
│   CloudFront    │◄──────│   CDN + WAF      │──────▶│ (Microservice)│
│   (Global)      │SSL     │(DDoS Protection)│      └──────────────┘
└─────────────────┘       └──────────────────┘              │
                                          │              │
                   ┌──────────────────────┼───────────────┼──────────────────────┐
                   ▼                      ▼               ▼                    ▼
         ┌──────────────┐    ┌──────────────┐    ┌──────────────┐    ┌──────────────┐
         │  Redis Cache │    │ PostgreSQL   │    │  Message Queue│    │  File Storage│
         │  (Clustered) │    │  (Primary+)  │    │   (RabbitMQ)  │    │   (S3/GCS)   │
         └──────────────┘    └──────────────┘    └──────────────┘    └──────────────┘
                   │                      │               │                    │
                   ▼                      ▼               ▼                    ▼
         ┌──────────────┐    ┌──────────────┐    ┌──────────────┐    ┌──────────────┐
         │  S3 Bucket   │    │  Monitoring  │    │  Backup      │    │  Disaster    │
         │  (Static)    │    │  (Prometheus│    │  Strategy    │    │  Recovery    │
         └──────────────┘    │ + Grafana)   │    └──────────────┘    └──────────────┘
            └───────────────┴──────────────┘
```

## Technology Stack

### Core Technologies
| Layer | Technology |
|-------|-----------|
| **Frontend** | Next.js 14+, React 18+, TypeScript, Tailwind CSS, shadcn/ui, Framer Motion, React Query, Zustand |
| **Backend** | Laravel 12, PHP 8.3, MySQL/PostgreSQL, Redis Queue, RabbitMQ, Horizon |
| **AI Services** | OpenAI API, Ollama (local fallback), LangChain integration, Vector Database (Pinecone/Milvus) |
| **Maps/Weather** | Mapbox, Google Maps API, OpenWeatherMap, Places API |
| **Payment** | Stripe Connect, PayPal, Multiple gateways, Recurring billing |
| **Infrastructure** | Kubernetes (EKS/GKE), Terraform, Docker Compose, AWS RDS, ElastiCache, CloudFront |
| **Monitoring** | Prometheus, Grafana, ELK Stack, Sentry, Datadog, New Relic |
| **Security** | OAuth2/OIDC, JWT, RBAC, MFA, HIPAA/GDPR compliance, Vault secrets |

## Quick Start

### Prerequisites
- Docker & Docker Compose v2+
- Node.js 18+
- PostgreSQL 15+
- Redis 7+
- Python 3.10+ (for AI services)

### Development Environment
```bash
# Clone repository
git clone https://github.com/voyageai/platform.git
cd voyageai-platform

# Install root dependencies
npm install

# Install backend dependencies
cd backend && composer install

# Install frontend dependencies
cd ../frontend && npm install

# Copy environment files
cp .env.example .env
cp .env.example.frontend .env.local

# Setup database and migrations
cd backend
php artisan migrate --seed
php artisan passport:install

# Start development services
docker-compose up --build

# Access applications
http://localhost:3000          # Frontend Dashboard
http://localhost:8000         # Backend API (Swagger at /api/docs)
http://localhost:8080         # API Gateway Health Check
http://localhost:9090         # Prometheus Metrics
http://localhost:3000         # Grafana Dashboard (credentials in .env)
```

### Production Deployment with Terraform
```bash
cd infra
terraform init
terraform plan -var="environment=prod"
terraform apply -auto-approve

# Verify deployment
kubectl get pods -n voyageai
```

## Feature Matrix

### ✅ Phase 1 - Core Foundation
- [x] User Authentication (JWT, OAuth2, Google/Facebook login)
- [x] Trip Creation & Management (CRUD operations)
- [x] AI Itinerary Generator (OpenAI + Ollama fallback)
- [x] Budget Calculator with real-time tracking
- [x] Expense Tracking by category
- [x] Weather Forecast integration
- [x] Maps & Location recommendations
- [x] Responsive Web Application with PWA support
- [x] Dark mode & accessibility (WCAG 2.1 AA)

### 🔄 Phase 2 - Scaling & Growth (6-12 months)
- [ ] Multi-language Support (i18n with 10+ languages)
- [ ] Team Collaboration Features (shared itineraries)
- [ ] PDF/Excel Export with branded templates
- [ ] Mobile Apps (React Native - iOS & Android)
- [ ] Subscription Tiers (Freemium/Premium)
- [ ] Booking Integration (Hotels, Flights, Activities)
- [ ] AI Chat Assistant (Multimodal, conversation memory)
- [ ] Offline Mode & Local Caching Service Workers
- [ ] Push Notifications & Email Reminders
- [ ] Review & Rating System

### 🚀 Phase 3 - Enterprise Scale (12-18 months)
- [ ] White-label Branding for Travel Agencies
- [ ] B2B API Marketplace & Third-party Integrations
- [ ] Machine Learning Personalization Engine
- [ ] Voice Assistant Integration (Smart speakers)
- [ ] AR/VR Experiences for destination previews
- [ ] Predictive Pricing Engine for flights/hotels
- [ ] Global Compliance (GDPR, CCPA, PDPA)
- [ ] Real-time Analytics Dashboard for admins
- [ ] Fraud Detection System with ML models
- [ ] Multi-currency Support with FX rates

## API Documentation

OpenAPI Specification available at: `docs/API_OPENAPI.yaml`

Access Swagger UI locally: `http://localhost:8000/api/docs`

### Key Endpoints

| Method | Endpoint | Description | Rate Limit |
|--------|----------|-------------|------------|
| POST | `/api/auth/register` | User registration | 5/min/IP |
| POST | `/api/auth/login` | Authentication & JWT token | 10/min/IP |
| GET | `/api/trips` | List user trips | 60/min |
| POST | `/api/trips` | Create new trip | 10/min |
| GET | `/api/trips/{id}` | Get trip details | 60/min |
| POST | `/api/trips/{id}/itinerary` | Generate AI itinerary | 3/min |
| GET | `/api/weather?location=Paris` | Weather forecast | 30/min |
| POST | `/api/expenses` | Record expense | 20/min |
| POST | `/ai/chat` | Chat with AI assistant | 5/min |
| GET | `/maps/recommendations?lat=xxx` | Location recommendations | 60/min |

## Security Considerations

### Production Requirements
1. Use HTTPS everywhere (TLS 1.3 minimum)
2. Implement Content Security Policy headers
3. Enable Rate Limiting at API gateway (100 req/min per IP)
4. Store secrets in vault (AWS Secrets Manager, HashiCorp Vault)
5. Regular penetration testing schedule (quarterly external audits)
6. Data encryption at rest (AES-258) for all sensitive data
7. Audit logs retention minimum 36 months
8. Automated vulnerability scanning integrated to CI/CD

### Compliance Standards
- ✅ PCI DSS Level 1 compliant (for payment processing)
- ✅ GDPR Article 30 compliance implemented
- ✅ HIPAA-ready architecture available
- ✅ SOC 2 Type II target certification Year 1
- ✅ CCPA/CPRA compliance module included

## Contributing

### Code Standards
- PSR-12 coding standards for PHP ESLint + Prettier for JavaScript/TypeScript
- TypeScript strict mode enforced
- Commit messages follow Conventional Commits spec
- All features require corresponding unit/integration tests
- CI/CD pipeline enforces quality gates (tests, lint, security scan)

### Testing Strategy
```bash
# Run all test suites
npm test                    # Jest/Vitest for frontend unit tests
npm run test:e2e            # Cypress/playwright E2E tests
php artisan test            # PHPUnit for backend tests

# Test coverage reports
php artisan test --coverage
npm run test:coverage

# Running specific test groups
npm run test:unit
npm run test:integration
php artisan test --group=integration
```

## Roadmap & Milestones

### Q1 2026 - Foundation Complete
- Microservices architecture fully deployed
- CI/CD pipelines automated for all services
- Production-ready infrastructure provisioned via IaC
- Comprehensive monitoring setup active

### Q2-Q3 2026 - Growth Phase
- Multi-region deployment across US/EU/APAC
- Customer onboarding flows complete
- Billing/subsystem integration live
- App store/marketplace beta launch

### Q4 2026 - Enterprise Expansion
- White-label portal for partner agencies
- Dedicated account management interface
- SLA-backed 99.9% uptime guarantees
- Enterprise SOC monitoring integration

## Support & Contact

For business inquiries or enterprise deployments:
- 📧 Email: sales@voyageai.com
- 📞 Phone: +1 (800) VOYAGE-AI
- 💬 Support: support@voyageai.com (response < 1 hour SLA)
- 🚨 Emergency: emergencies@voyageai.com (24/7 response team)
- 🐛 GitHub Issues: https://github.com/voyageai/platform/issues/security (security issues only)

## License

MIT License - See LICENSE file for details.

---

*Built for travelers, engineered for enterprises. 🌍✈️*
