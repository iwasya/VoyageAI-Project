output "environment" {
  value = var.environment
  description = "Current environment name"
}

output "region" {
  value = var.region
  description = "AWS region"
}

output "db_endpoint" {
  value = aws_db_instance.postgresql.endpoint
  description = "PostgreSQL endpoint URL"
}

output "db_port" {
  value = aws_db_instance.postgresql.port
  description = "PostgreSQL port number"
}

output "cache_cluster_id" {
  value = elasticache_redis_cluster.cache.id
  description = "Redis cache cluster ID"
}

output "cache_endpoint" {
  value = "${elasticache_redis_cluster.cache.primary_endpoint}:${elasticache_redis_cluster.cache.port}"
  description = "Redis cache endpoint"
}

output "asg_name" {
  value = aws_autoscaling_group.asg.name
  description = "Auto Scaling Group name"
}

output "load_balancer_dns" {
  value = aws_lb.alb.dns_name
  description = "Application Load Balancer DNS name"
}

output "cloudfront_distribution_id" {
  value = aws_cloudfront_distribution.frontend.id
  description = "CloudFront distribution ID"
}

output "cloudfront_domain_name" {
  value = aws_cloudfront_distribution.frontend.domain_name
  description = "CloudFront domain name"
}

output "s3_bucket_name" {
  value = aws_s3_bucket.website.bucket
  description = "S3 bucket name for static assets"
}

output "api_gateway_url" {
  value = var.api_gateway_url != "" ? var.api_gateway_url : "https://${aws_cloudfront_distribution.frontend.domain_name}"
  description = "API Gateway URL"
}