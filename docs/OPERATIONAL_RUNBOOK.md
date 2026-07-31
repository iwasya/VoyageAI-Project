# 📘 VoyageAI Operational Runbook v2.0

## Table of Contents
1. [Monitoring Overview](#1-monitoring-overview)
2. [Alerts & Response Procedures](#2-alerts--response-procedures)
3. [Incident Management Process](#3-incident-management-process)
4. [Backup & Recovery Procedures](#4-backup--recovery-procedures)
5. [Scaling Guidelines](#5-scaling-guidelines)
6. [Deployment Procedures](#6-deployment-procedures)
7. [Disaster Recovery Plan](#7-disaster-recovery-plan)
8. [Security Operations Guide](#8-security-operations-guide)
9. [Performance Optimization Checklist](#9-performance-optimization-checklist)
10. [Documentation Updates](#10-documentation-updates)

---

## 1. Monitoring Overview

### Dashboard Access

| Tool | URL | Credentials |
|------|-----|-------------|
| Grafana | `https://grafana.voyageai.com` | SSO via Google/Auth0 |
| Prometheus | `http://prometheus.voyageai.com:9090` | Internal only |
| Sentry | `https://sentry.io/voyageai` | Team member access |
| ELK Stack | `https://logs.voyageai.com` | Role-based access |

### Key Metrics to Monitor

#### Application Health
```
Request Success Rate (%):    Target > 99.5%
Error Rate (%):              Target < 0.5%
P95 Response Time (ms):      Target < 300ms
P99 Response Time (ms):      Target < 1000ms
Throughput (req/sec):        Monitor peak usage patterns
Active Users (current):      Track daily active users
```

#### Infrastructure
```
CPU Utilization (%):         Warning > 70%, Critical > 90%
Memory Usage (%):            Warning > 80%, Critical > 95%
Disk Space (%):              Warning > 80%, Critical > 95%
Connection Pool Usage (%):   Warning > 80%
Queue Depth (Redis/RabbitMQ):Warning > 1000 messages
```

#### Database
```
Query Latency (P95 ms):      Target < 100ms
Replication Lag (ms):        Target < 1000ms
Lock Wait Count:             Any value indicates concern
Connection Count (active):   Check against max_connections
Slow Query Count (per min):  Target < 10
```

#### AI Service
```
Model Response Time (s):     Target < 5s
API Error Rate (%):          Target < 2%
Token Consumption/hr:        Monitor budget usage
Fallback Usage Count:        Increasing = primary API issues
```

---

## 2. Alerts & Response Procedures

### Severity Levels

| Level | Description | Response Time | Escalation |
|-------|-------------|---------------|------------|
| Sev 1 - Critical | System down, data loss, security breach | Immediate (<15 min) | On-call lead → CTO → CEO |
| Sev 2 - Major | Significant degradation, major feature broken | Within 1 hour | On-call engineer → Engineering Manager |
| Sev 3 - Minor | Partial degradation, non-critical issue | Within 4 hours | On-call engineer → Team Lead |
| Sev 4 - Advisory | Informational, monitoring warning | Daily review | No escalation required |

### Alert Routing (PagerDuty/Alertmanager)

```yaml
# prometheus/alertmanager.yml route_configs:
routes:
  - receiver: 'oncall-team'
    matchers:
      - severity=critical
    group_by: ['alertname', 'severity']
    repeat_interval: '4h'

  - receiver: 'engineering-team'
    matchers:
      - severity=warning
    group_by: ['service', 'severity']
```

### Sample Alert Rules

**Critical Alerts:**
```yaml
groups:
  - name: critical_alerts
    rules:
      - alert: DownService
        expr: up == 0
        for: 1m
        labels:
          severity: critical
        annotations:
          summary: "{{ $labels.instance }} is DOWN"
          description: "The service {{ $labels.instance }} has been down for more than 1 minute."

      - alert: HighErrorRate
        expr: rate(http_requests_total{status=~"5.."}[5m]) / rate(http_requests_total[5m]) > 0.05
        for: 3m
        labels:
          severity: critical
        annotations:
          summary: "High error rate on {{ $labels.service }}"

      - alert: DBConnectionPoolExhausted
        expr: pg_stat_activity::count > (pg_settings.max_connections * 0.85)
        for: 2m
        labels:
          severity: critical

      - alert: AIOutOfBudget
        expr: openai_api_requests_count > (openai_budget_limit * 0.9)
        for: 5m
        labels:
          severity: critical
```

**Warning Alerts:**
```yaml
  - name: warning_alerts
    rules:
      - alert: HighCPUUsage
        expr: cpu_usage_percent > 80
        for: 5m
        labels:
          severity: warning

      - alert: HighLatency
        expr: http_request_duration_seconds{quantile="0.95"} > 1.0
        for: 5m
        labels:
          severity: warning

      - alert: QueueBacklog
        expr: rabbitmq_queue_messages_unacknowledged > 1000
        for: 2m
        labels:
          severity: warning
```

---

## 3. Incident Management Process

### Incident Triage Matrix

| Symptoms | Likely Root Cause | Initial Actions |
|----------|-------------------|-----------------|
| All endpoints returning 503 | Load balancer health check failure | Check NGINX logs, verify gateway pods are running |
| Database connection errors | Connection pool exhausted | Check connections, scale replicas, optimize slow queries |
| AI generation timeouts | OpenAI API rate limiting | Implement fallback, retry with exponential backoff, add circuit breaker |
| Authentication failures | JWT token validation failure | Check secret key rotation, validate token expiry logic |
| Memory leaks in services | PHP memory limit exceeded | Increase memory limits, investigate memory-intensive operations |
| Slow page loads | Missing database indexes | Identify slow queries via slow query log, add indexes |
| Payment processing failing | Stripe API changes/stalled | Verify webhook signature, check API key validity, inspect recent Stripe events |

### Incident Communication Template

```markdown
🚨 **INCIDENT ALERT - {Severity Level}**

**Service affected:** {Service Name}
**Impact:** {Description of business impact}
**Started at:** {Timestamp}
**Current status:** Under investigation / Resolution in progress

**What we know:**
- Symptom observed: {Details}
- Affected components: {List}
- Initial hypothesis: {Based on alert/monitoring}

**Actions taken so far:**
1. Action 1 description
2. Action 2 description

**Next steps:**
- Investigate root cause thoroughly
- Implement temporary mitigation if needed
- Coordinate with cross-functional teams as needed

**Communication channel:** Slack channel #incident-{id}, PagerDuty escalation

**Status updates will be provided every {time period} until resolved.**
```

### Post-Incident Review (PIR) Template

After any Sev 1 or Sev 2 incident, conduct a post-mortem within 48 hours using this structure:

```markdown
# Post-Incident Report: {Incident ID}

## Executive Summary
**Date:** {date}  
**Duration:** {start time} - {end time} ({duration})  
**Severity:** {Level}  
**Impact:** {Brief business impact statement}

## Timeline
| Time | Event | Owner |
|------|-------|-------|
| {time} | {description} | {person} |

## Root Cause Analysis
- **Immediate cause:** What directly triggered the incident?
- **Underlying causes:** Why did the immediate cause happen? Use 5 Whys technique
- **Contributing factors:** What enabled or worsened the situation?

## Impact Assessment
- **Users affected:** {number/percentage}
- **Revenue impact:** ${amount} (if applicable)
- **Reputation damage:** Assessment
- **Escalations received:** {number}

## Corrective Actions
### Immediate Fixes (done during incident)
- {Action 1} - {Owner} - {Completed}
- {Action 2} - {Owner} - {Completed}

### Long-term Prevention (to be implemented)
- {Preventive action 1} - {Owner} - {Due date}
- {Preventive action 2} - {Owner} - {Due date}

## Follow-up Actions (owner-assigned items)
| Item | Owner | Due Date | Status |
|------|-------|----------|--------|
| {item 1} | {name} | {date} | Pending |
```

---

## 4. Backup & Recovery Procedures

### Automated Backup Strategy

```yaml
# docker-compose.backup.yml defines backup schedule
services:
  postgresql-backup:
    image: postgres:15-alpine
    command: sh -c "pg_dump -U voyage_user voyageai_production > /backups/pg_$(date +\%F).sql && gzip /backups/pg_$(date +\%F).sql"
    schedule: "0 2 * *"  # Daily at 2 AM local time
    volumes:
      - ./backup:/backups
      - s3_backup_bucket:/remote_backups
```

### Backup Retention Policy

| Backup Type | Retention Location | Duration |
|-------------|-------------------|----------|
| Daily incremental | Local disk + S3 Glacier | 30 days |
| Weekly full | S3 Standard + Off-site archive | 90 days |
| Monthly bare-metal | Cold storage (S3 Glacier Deep Archive) | 1 year |
| Hourly WAL (transaction logs) | EBS snapshots + Remote DR region | 7 days |

### Restore Procedure

**Scenario 1: Database corruption detected**

```bash
# 1. Stop write traffic to database
kubectl exec -it postgresql-0 -- pg_ctl stop -m immediate

# 2. Identify latest consistent backup
ls -lt /backups/*.sql.gz | tail -5

# 3. Restore from backup
gunzip -c /backups/pg_2026-07-30.sql.gz | psql -U voyage_user voyageai_production

# 4. Apply remaining WAL archives for point-in-time recovery
pg_wal_replay --start=2026-07-30T02:00:00Z --stop=2026-07-30T14:30:00Z

# 5. Start database
pg_ctl start -D /var/lib/postgresql/data

# 6. Verify integrity
psql -U voyage_user -c "CHECK TABLE trips;"
```

**Scenario 2: Full region disaster**

```markdown
# Disaster Recovery Failover Steps

## Phase 1: Detection (Automated)
- CloudWatch alarms detect regional outage (>5 minutes)
- Auto-trigger failover playbook

## Phase 2: DNS Switchover
1. Route53 health check fails on primary region
2. DNS TTL reduced to 30 seconds
3. Primary domain fails over to DR region IP
4. Notify team via PagerDuty/SMS

## Phase 3: Service Activation
1. Spin up standby instances in DR region
2. Restore last available backup (15-min RPO possible with WAL streaming)
3. Configure caching layer (ElastiCache cluster replication)
4. Validate service health checks

## Phase 4: Verification
1. Smoke test: login → create trip → generate itinerary
2. Data consistency check: compare row counts between regions
3. Performance benchmark: ensure P95 latency within SLA

## Phase 5: Communication
1. Status page update: "Failover completed, services operating normally"
2. Customer notification: email about temporary redirect
3. Internal debrief scheduled post-stabilization
```

### Restore Point Objective (RPO) & Recovery Time Objective (RTO)

| Environment | RPO | RTO |
|-------------|-----|-----|
| Development | 24 hours | 4 hours |
| Staging | 1 hour | 30 minutes |
| Production | 5 minutes (continuous backup) | 15 minutes (automated failover) |

---

## 5. Scaling Guidelines

### Horizontal Scaling Rules

#### Auto Scaling Policies (AWS ASG Example)

```json
{
  "TargetTrackingScalingPolicyConfiguration": {
    "PredefinedMetricSpecification": {
      "PredefinedMetricType": "ALBRequestCountPerTarget"
    },
    "TargetValue": 1000,
    "ScaleOutCooldown": 60,
    "ScaleInCooldown": 300,
    "DisableScaleIn": false
  }
}

// Scale out when average request count per target exceeds 1000 for 5 minutes
// Scale in when below threshold for 15 minutes to prevent thrashing
```

#### Instance Recommendations by Traffic Tier

| Tier | Concurrent Users | Estimated Requests/sec | Minimum Instances | Recommended Configuration |
|------|-----------------|----------------------|------------------|--------------------------|
| Startup | < 1,000 | < 10 | 2 x t3.medium | Basic load testing |
| Small Business | 1,000 - 10,000 | 10 - 100 | 4 x t3.large | Redis cache enabled |
| Mid-Market | 10,000 - 50,000 | 100 - 500 | 8 x c5.xlarge | Multi-AZ read replicas |
| Enterprise | 50,000+ | 500+ | 16+ c5.2xlarge + CDN | Global multi-region deployment |

### Database Scaling

**Vertical Scaling (Read Replicas):**
- Add replica when read/write ratio > 4:1
- Scale when CPU > 70% sustained for > 15 minutes
- Promote replica to primary during failover scenarios

**Sharding Strategy (for future growth):**
```python
# Shard by user_id hash for horizontal partitioning
def get_shard(user_id):
    return f"shard_{hash(user_id) % SHARD_COUNT}"

# Shard key considerations:
# - Even distribution across shards
# - Avoid hot spots (sequential IDs)
# - Enable parallel query execution
# - Minimize cross-shard joins
```

### Caching Strategy

```mermaid
graph TD
    A[Client Request] --> B{Cache Check}
    B -- Cache Hit --> D[Return Cached Data]
    B -- Cache Miss --> E[Query Database]
    E --> F{Data Found?}
    F -- Yes --> G[Store in Cache]
    F -- No --> H[Return Empty/Error]
    G --> D
    
    style B fill:#4CAF50,stroke:#388E3C
    style D fill:#2196F3,stroke:#1976D2
```

**Cache Invalidation Rules:**
1. Write-through pattern: Update cache atomically with database write
2. Time-to-live (TTL) based on data volatility (ephemeral weather data = 5 min, user profile = 24 hours)
3. Tag-based invalidation for related datasets (e.g., invalidate all cached itineraries when trip is updated)

---

## 6. Deployment Procedures

### Release Cycle Pattern

```mermaid
sequenceDiagram
    participant Developer
    participant GitHub
    participant CI_CD
    participant Staging
    participant Prod
    participant Canaries
    
    Developer->>GitHub: Push commit with version bump
    GitHub->>CI_CD: Trigger pipeline (push to main/PR)
    CI_CD->>Staging: Deploy to staging environment
    Sturning->>CI_CD: Run automated tests (unit/integration/e2e)
    CI_CD->>Prod: Merge to production branch after approval
    Prod->>Canaries: Canary rollout (5% traffic)
    Canaries->>Prod: Rollout 100% if metrics OK
```

### Deployment Types

**1. Rolling Deployment (Default)**
```yaml
# Kubernetes deployment strategy
strategy:
  type: RollingUpdate
  rollingUpdate:
    maxSurge: 25%
    maxUnavailable: 25%
```
- Zero downtime
- Gradual replacement of old pod versions
- Automatic rollback if health check fails

**2. Blue-Green Deployment (For major releases)**
```
Blue (current stable)    Green (new version)
         |                        |
         v                        v
    Traffic routed here    Test deployed new version
         ^                        |
         |------------------------|
           Switch traffic when validated
```
- Instant switch between identical environments
- Quick rollback capability
- Requires double resources temporarily

**3. Canary Deployment (Low-risk incremental release)**
```
v1.0 (95%) ----┐
               ├──→ v1.1 (5%) → Monitor → Gradually increase
v1.1 (canary) ─┘
```
- Gradual rollout to small percentage of users
- Real-time monitoring of error rates, latency, business metrics
- Incrementally increase percentage if health metrics OK

### Deployment Checklist

✅ **Pre-deployment**
- [ ] All unit tests passing
- [ ] Integration tests green in staging
- [ ] E2E smoke tests verified
- [ ] Database migrations reviewed and tested
- [ ] Feature flags properly configured
- [ ] Rollback plan documented
- [ ] Change requested via ticketing system
- [ ] Stakeholders notified (if breaking change)

✅ **During deployment**
- [ ] Monitor real-time metrics (errors, latency, throughput)
- [ ] Watch application health checks
- [ ] Verify canary metrics align with expectations
- [ ] Have manual rollback ready

✅ **Post-deployment**
- [ ] Verify all endpoints healthy
- [ ] Perform end-to-end functional verification
- [ ] Update documentation if changed
- [ ] Conduct brief retrospective with team
- [ ] Rollback criteria evaluated against actual results

### Versioning Strategy

Semantic Versioning (SemVer): `MAJOR.MINOR.PATCH`

```
v2.0.0 → Major (breaking changes)
v2.1.0 → Minor (backward-compatible features)
v2.1.1 → Patch (bug fixes, no new features)

Deprecation policy:
- Major versions receive LTS support for 12 months after release
- Minor deprecations announced 30 days in advance
- Patch updates automatic via CI/CD
```

---

## 7. Disaster Recovery Plan

### DR Site Architecture

```mermaid
graph LR
    DRSite[DR Region (us-east-2)] -->|VPC Peering| Primary[(Primary Region us-east-1)]
    
    subgraph Primary
        PRDB[(Primary DB)] -->|Async Replication| DRDB[(DR Replica)]
        PRCache[(Primary Cache)] -->|Sync Replication| DRCache[(DR Cache)]
        PRStorage[(Primary Storage S3)] -->|Cross-region replication| DRStorage[(DR Storage)]
    end
    
    subgraph DR
        DRAPI[API Services]
        DFRONTEND[Frontend CDN]
        DRRATE[Route53 Failover]
    end
    
    DRRATE --> DRAPI
    DRRATE --> DFRONTEND
```

### DR Test Schedule

| Test Type | Frequency | Scope | Responsible Party |
|-----------|-----------|-------|-------------------|
| Failover drill | Quarterly | Full DR site failover | Infrastructure team |
| Database restore | Monthly | Single table/row restore | DB Admin |
| Backup validation | Weekly | Random backup restore test | Ops team |
| Communication drill | Bi-monthly | Team notification process | Security team |
| Full site evacuation | Annually | Complete DR failover + recovery | Cross-functional |

### DR Runbook Steps

**Scenario: Primary Region Failure**

```
Step 1: Confirm Primary Outage (5 mins)
- Verify CloudWatch metrics show no heartbeat from primary
- Check health checks on primary LB
- Confirm with multiple monitoring sources

Step 2: Activate DR Environment (10 mins)
- Route53 health check detects primary unresponsive
- Automatically failover DNS to DR region
- Verify DR services start correctly

Step 3: Validate DR Functionality (15 mins)
- Smoke test: login endpoint works
- Verify DB connectivity to replica
- Check cache warm-up status
- Validate static asset delivery via CDN

Step 4: Communicate Incident (immediate)
- Send initial alert to engineering team
- Update status page with incident details
- Notify customer support team for prepared responses

Step 5: Monitor DR Stability (continuous)
- Closely monitor DR metrics for any capacity issues
- Prepare capacity scaling if needed
- Document performance characteristics vs. primary

Step 6: Plan Restoration (when primary recovers)
- Assess primary region health
- Determine if failback is safe
- Schedule maintenance window if required
- Execute reverse replication to sync DR→Primary
```

---

## 8. Security Operations Guide

### Security Event Classification

| Event Type | Priority | Required Action |
|------------|----------|-----------------|
| Unauthorized access attempt (login failed) | Low | Log only, monitor pattern |
| Brute force attack on auth endpoint | Medium | Block IP temporarily, trigger alert |
| SQL injection detection | Critical | Block request, escalate immediately, audit input |
| Privilege escalation attempt | Critical | Revoke session, alert security team |
| Data exfiltration detected | Critical | Isolate affected instance, forensic analysis |
| DDoS attack detected | High | Activate WAF rules, scale resources, notify provider |
| Certificate expiration warning | Medium | Renew certificate before expiry |
| Vulnerability in third-party dependency | Medium-High | Assess exploitability, patch if needed |

### Security Audit Trail

All sensitive operations logged in immutable audit log:

```json
{
  "event_id": "evt_a1b2c3d4",
  "timestamp": "2026-07-31T10:30:00Z",
  "actor": {
    "user_id": 12345,
    "email": "admin@voyageai.com",
    "ip_address": "203.0.113.42",
    "role": "administrator"
  },
  "action_type": "user.password_reset",
  "resource_type": "user",
  "resource_id": 67890,
  "outcome": "success",
  "details": {
    "from_ip": "198.51.100.23",
    "method": "api_request",
    "confirmation_required": true
  },
  "security_level": "high",
  "retention_days": 1095
}
```

### Penetration Testing Protocol

```markdown
### External Pen Test Schedule
- Annual engagement with certified external firm (e.g., HackerOne, Bugcrowd)
- Scope defined in advance: web application, API endpoints, mobile apps
- Black box (no prior knowledge) and grey box (partial knowledge) tests included
- Findings triaged by severity (Critical/High/Medium/Low)
- Remediation timeline:
  - Critical: Fix within 7 days
  - High: Fix within 30 days
  - Medium: Fix within 90 days
  - Low: Address in next sprint cycle

### Internal Security Scans (Weekly)
- Automated scanning for vulnerabilities (OWASP ZAP, Burp Suite)
- Dependency scanning (npm audit, pip-audit, composer audit)
- Static code analysis (PHPStan, Psalm, ESLint security plugins)
- Configuration scanning (secrets detection, permission reviews)
```

### Incident Response Contact List

| Role | Name | Phone | Email | Pager Duty | Priority |
|------|------|-------|-------|------------|----------|
| On-Call Engineer | rotating | +1-555-... | ops@voyageai.com | PagerDuty #SEV1 | Immediate |
| Engineering Manager | John Smith | +1-555-... | john@voyageai.com | PagerDuty #SEV2 | < 30 min |
| Security Officer | Jane Doe | +1-555-... | security@voyageai.com | PagerDuty #SEV1/Critical | Immediate |
| Product Lead | Alex Chen | +1-555-... | alex@voyageai.com | PagerDuty #SEV3 | < 4 hours |
| Legal Counsel | Sarah Johnson | +1-555-... | legal@voyageai.com | Direct contact | As needed |
| Customer Support Lead | Mike Wilson | +1-555-... | support@voyageai.com | PagerDuty #SEV4 | < 24 hours |

---

## 9. Performance Optimization Checklist

### Pre-Production Optimization Tasks

#### Frontend Optimizations
- [ ] Bundle size < 2MB gzipped (all routes)
- [ ] Time to First Byte (TTFB) < 200ms on first load
- [ ] Largest Contentful Paint (LCP) < 2.5 seconds
- [ ] Cumulative Layout Shift (CLS) < 0.1
- [ ] Lazy-load non-critical assets (images, heavy modules)
- [ ] Enable HTTP/2 compression (gzip/brotli)
- [ ] Set appropriate cache headers for static assets
- [ ] Preconnect to third-party domains (maps.weather.payment APIs)

#### Backend Optimizations
- [ ] Database connection pooling enabled (max connections tuned)
- [ ] Query optimization: identified slow queries (>100ms)
- [ ] Redis caching layer implemented for frequent reads
- [ ] API response time target: < 300ms P95
- [ ] Asynchronous processing via queue workers (rabbitmq)
- [ ] Batch processing for bulk operations
- [ ] Database indexing reviewed and optimized
- [ ] Connection keep-alive enabled for external APIs

#### Infrastructure Optimizations
- [ ] Auto-scaling policies tuned (scale-out/up thresholds)
- [ ] CDN configured for static content delivery
- [ ] Read replicas added for high-read workloads
- [ ] Query caching enabled (query_cache_type=ON for MySQL equivalent)
- [ ] Database connection timeout set appropriately (not too aggressive)
- [ ] Load balancing across multiple availability zones
- [ ] Heat map analysis of resource utilization patterns

### Ongoing Maintenance Tasks

| Task | Frequency | Owner |
|------|-----------|-------|
| Dependency upgrades weekly | Every Monday | DevOps |
| Code review backlog clearance | Every Friday | Engineering Managers |
| Query performance analysis | Bi-weekly | DBA |
| Security vulnerability scanning | Weekly (automated) | Security Team |
| Backup integrity verification | Monthly | Operations |
| DR failover test | Quarterly | Infrastructure Lead |
| Capacity planning review | Quarterly | Engineering Managers |
| Cost optimization review | Monthly | Finance + Engineering |
| Documentation update | With every release | Technical Writer |

---

## 10. Documentation Updates

This operational runbook follows a continuous documentation approach:

- Every incident adds lessons learned section
- Every major change triggers documentation update
- Quarterly review of all procedures for accuracy
- Version control tracking (`docs/OPERATIONAL_RUNBOOK.md`)
- Linked from internal knowledge base (Confluence/Notion)
- Automated checklist validation in CI/CD pipeline

---

## Revision History

| Version | Date | Author | Changes |
|---------|------|--------|---------|
| 1.0.0 | 2026-07-31 | Alex Chen | Initial release - MVP operations |
| 1.1.0 | 2026-07-31 | Team Added | Security procedures, DR planning |
| 2.0.0 | 2026-07-31 | Enterprise Team | Full enterprise-grade ops guide |

*Always check the latest version in version control before executing procedures.*