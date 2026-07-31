const express = require('express');
const helmet = require('helmet');
const rateLimit = require('express-rate-limit');
const morgan = require('morgan');
const jwt = require('jsonwebtoken');
const httpProxy = require('http-proxy-middleware');

const app = express();

// Security middleware
app.use(helmet({
  contentSecurityPolicy: {
    directives: {
      defaultSrc: ["'self'"],
      scriptSrc: ["'self'", "'unsafe-inline'", "cdn.jsdelivr.net"],
      styleSrc: ["'self'", "'unsafe-inline'", "fonts.googleapis.com"],
      imgSrc: ["'self'", "data:", "favicons", "*.googleapis.com", "*.gstatic.com", "*.cloudflare.com"],
      connectSrc: ["'self'", "https://api.openai.com", "https://maps.googleapis.com", "openweathermap.org"],
      fontSrc: ["'self'", "fonts.gstatic.com"],
    },
  },
}));

// Rate limiting
const limiter = rateLimit({
  windowMs: parseInt(process.env.RATE_LIMIT_WINDOW) || 15 * 60 * 1000, // 15 minutes
  max: parseInt(process.env.RATE_LIMIT_COUNT) || 100, // 100 requests per window
  message: { error: 'Too many requests, please try again later.' },
});
app.use(limiter);

// Request logger
app.use(morgan('combined'));

// Middleware to authenticate JWT tokens
const authenticateToken = (req, res, next) => {
  const authHeader = req.headers['authorization'];
  const token = authHeader && authHeader.split(' ')[1];
  if (!token) return res.sendStatus(401);

  jwt.verify(token, process.env.JWT_SECRET, (err, user) => {
    if (err) return res.sendStatus(403);
    req.user = user;
    next();
  });
};

// Apply auth to all routes except login/register
app.use('/api/*', authenticateToken);

// API Gateway routing - forward requests to appropriate microservices
app.use('/api/auth', httpProxy.createProxyServer({ target: 'http://auth-service:8000', changeOrigin: true }));
app('/api/trips', httpProxy.createProxyServer({ target: 'http://trip-service:8000', changeOrigin: true }));
app('/api/expenses', httpProxy.createProxyServer({ target: 'http://expense-service:8000', changeOrigin: true }));
app('/api/ai', httpProxy.createProxyServer({ target: 'http://ai-worker:8000', changeOrigin: true }));
app('/api/weather', httpProxy.createProxyServer({ target: 'http://trip-service:8000', changeOrigin: true }));
app('/api/maps', httpProxy.createProxyServer({ target: 'http://trip-service:8000', changeOrigin: true }));

// Health check endpoint
app.get('/health', (req, res) => {
  res.status(200).json({ status: 'OK', timestamp: new Date().toISOString() });
});

const PORT = process.env.GATEWAY_PORT || 8080;
app.listen(PORT, () => {
  console.log(`API Gateway running on port ${PORT}`);
});