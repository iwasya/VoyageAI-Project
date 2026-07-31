terraform {
  required_version = ">= 1.0.0"
  required_providers {
    aws = {
      source  = "hashicorp/aws"
      version = "~> 5.0"
    }
    random = {
      source  = "hashicorp/random"
      version = "~> 3.0"
    }
  }
}

provider "aws" {
  region = var.region
}

variable "region" {
  description = "AWS Region"
  type        = string
  default     = "us-east-1"
}

variable "environment" {
  description = "Environment name (dev, staging, prod)"
  type        = string
  default     = "dev"
}

variable "instance_count" {
  description = "Number of application instances"
  type        = number
  default     = 2
}

variable "instance_type" {
  description = "EC2 instance type"
  type        = string
  default     = "t3.medium"
}

# VPC with public and private subnets
module "vpc" {
  source  = "terraform-aws-modules/vpc/aws"
  version = "5.0"

  name               = "${var.environment}-voyageai"
  cidr               = "10.0.0.0/16"
  azs                = ["us-east-1a", "us-east-1b"]
  public_subnets     = ["10.0.1.0/24", "10.0.2.0/24"]
  private_subnets    = ["10.0.10.0/24", "10.0.11.0/24"]

  enable_nat_gateway         = true
  single_nat_gateway         = true
  enable_dns_hostnames       = true
  enable_dns_support         = true
}

# RDS Multi-AZ PostgreSQL for production high availability
resource "aws_db_instance" "postgresql" {
  identifier              = "${var.environment}-voyageai-db"
  engine                  = "postgres"
  engine_version          = "15.3"
  instance_class          = db_instance.class
  allocated_storage       = 100
  storage_type            = "gp3"
  multi_az                = var.environment == "prod" ? true : false
  skip_final_snapshot     = false
  final_snapshot_prefix   = "${var.environment}-voyageai-db-snapshot"

  database_name = "voyageai"
  username      = "voyage_user"
  password      = var.db_password

  vpc_security_group_ids = [aws_security_group.db_sg.id]
  db_subnet_group_name   = module.vpc.db_subnet_group_name

  maintenance_window = "sun:03:00-sun:04:00"
  backup_retention_period  = 7
  automated_backup_retention_period = 14
  copy_tags_to_snapshot    = true
  delete_protection      = var.environment == "prod" ? true : false

  tags = {
    Environment = var.environment
    Owner       = "VoyageAI Team"
    Project     = "voyageai"
  }
}

# ElastiCache Redis Cluster for caching
resource "elasticache_redis_cluster" "cache" {
  cluster_id           = "${var.environment}-voyageai-cache"
  node_type            = cache_node.type
  num_cache_nodes      = var.environment == "prod" ? 2 : 1
  port                 = 6379
  engine               = "redis"
  engine_version       = "7.0"
  subnet_group_name    = elasticache_subnet_group.cache.name

  automatic_failure_recovery_enabled = true
  notification_topics              = [aws_sns_topic.redis_alert.arn]
  parameter_family                   = "redis7.x"
  security_groups                  = [aws_security_group.cache_sg.id]

  tags = {
    Environment = var.environment
    Owner       = "VoyageAI Team"
  }
}

# Auto Scaling Group with Application Load Balancer
resource "aws_autoscaling_group" "asg" {
  desired_capacity  = var.instance_count
  max_size          = var.instance_count * 2
  min_size          = 1

  vpc_zone_identifier = module.vpc.private_subnets

  launch_template {
    id      = aws_launch_template.app.id
    version = "$Latest"
  }

  tag {
    key                 = Name
    value               = "${var.environment}-voyageai-worker"
    propagate_at_launch = true
  }

  health_check_type               = "ELB"
  health_check_grace_period       = 300
  termination_policies            = ["OldestInstance", "ClosestToNextInstanceHour"]
}

# Security groups for microservices
resource "aws_security_group" "api_sg" {
  name        = "${var.environment}-api-security-group"
  description = "Security group for API services"

  ingress {
    from_port   = 8080
    to_port     = 8080
    protocol    = "tcp"
    cidr_blocks = ["0.0.0.0/0"]
  }

  ingress {
    from_port   = 443
    to_port     = 443
    protocol    = "tcp"
    cidr_blocks = ["0.0.0.0/0"]
  }

  egress {
    from_port   = 0
    to_port     = 0
    protocol    = "-1"
    cidr_blocks = ["0.0.0.0/0"]
  }

  tags = {
    Environment = var.environment
    Name        = "API Security Group"
  }
}

# CloudFront distribution for CDN
resource "aws_cloudfront_distribution" "frontend" {
  origin_configs = [{
    s3_bucket_source_id = "${var.environment}-voyageai-bucket"
    domain_name         = aws_s3_bucket.website.bucket_regional_domain_name
    custom_origin {
      domain_name = aws_s3_bucket.website.bucket_regional_domain_name
      http_port   = 80
      https_port  = 443
      origin_protocol_policy = "https-only"
      origin_ssl_protocols = ["TLSv1.2", "TLSv1.3"]
    }
  }]

  enabled             = true
  is_ipv6_enabled     = true
  comment             = "CDN for VoyageAI Frontend"

  default_root_object = "index.html"

  default_cache_behavior {
    target_origin_id = "voyageai-origin"
    viewer_protocol_policy = "redirect-to-https"
    min_ttl          = 0
    default_ttl      = 3600
    max_ttl          = 86400
    allowed_methods  = ["HEAD", "GET", "OPTIONS"]
    cached_methods   = ["HEAD", "GET", "OPTIONS"]

    forwarded_values {
      query_string = false
      cookies {
        forward = none
      }
    }
  }

  restrictions {
    geo_restriction {
      restriction_type = "none"
    }
  }

  viewers_protocol_policy = "allow-all"
  price_class             = "PriceClass_100"

  tags = {
    Environment = var.environment
    ManagedBy   = "Terraform"
  }
}

# S3 bucket for static frontend assets
resource "aws_s3_bucket" "website" {
  bucket = "${var.environment}-voyageai-frontend-${random.suffix.id}"
}

resource "aws_s3_bucket_versioning" "website" {
  bucket = aws_s3_bucket.website.id
  versioning_configuration {
    status = "Enabled"
  }
}

resource "aws_s3_bucket_public_access_block" "website" {
  bucket = aws_s3_bucket.website.id

  block_public_acls       = true
  block_public_policy     = true
  ignore_public_acls      = true
  restrict_public_buckets = true
}

# Route53 domain configuration (example)
resource "route53_record" "www" {
  zone_id = route53_zone.main.zone_id
  name    = "www.voyageai.com"
  type    = "A"

  alias {
    name                   = aws_cloudfront_distribution.frontend.domain_name
    zone_id                = aws_cloudfront_distribution.frontest.hosted_zone_id
    evaluate_target_health = false
  }
}