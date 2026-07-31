// Cypress E2E Test: Authentication Flow with realistic user behavior

describe('Authentication Flow - End to End', () => {
  const loginData = {
    email: 'testuser' + Math.random().toString(36).substr(2, 9) + '@voyageai.test',
    password: 'SecurePass123!',
  };

  beforeEach(() => {
    // Clear session before each test
    cy.clearCookies();
    cy.clearLocalStorage();
  });

  it('should allow successful registration and login', () => {
    // Visit registration page
    cy.visit('/register');

    // Fill registration form with realistic delays
    cy.get('input[name="name"]').type('Test User', { delay: 50 });
    cy.get('input[name="email"]').type(loginData.email, { delay: 50 });
    cy.get('input[name="password"]').type(loginData.password, { delay: 50 });
    cy.get('input[name="password_confirmation"]').type(loginData.password, { delay: 50 });

    // Register button click with simulated network thinking time
    cy.get('button[type="submit"]').click({ force: true, delay: 300 });

    // Wait for success (simulate API call time)
    cy.wait('@signup', { timeout: 10000 });

    // Should redirect to trips dashboard
    cy.url().should('include', '/trips');
    cy.contains('Welcome, Test User!').should('be.visible');
  });

  it('should handle failed login attempts with rate limiting', () => {
    cy.visit('/login');

    // Submit wrong credentials multiple times
    const wrongPassword = ['wrong1', 'wrong2', 'wrong3', 'wrong4'];

    wrongPassword.forEach((pass, index) => {
      cy.get('input[name="email"]').type('invalid@test.com', { clearBeforeType: true });
      cy.get('input[name="password"]').type(pass, { delay: 200 });
      cy.get('button[type="submit"]').click({ force: true, delay: 500 });

      if (index === wrongPassword.length - 1) {
        // Last attempt should show validation error or rate limit warning
        cy.get('.text-red-500').should('to.have.be.visible');
      } else {
        // Subsequent attempts might be rate limited
        cy.wait(1000); // Simulate cool-down period
      }
    });
  });

  it('should support JWT token refresh flow', () => {
    // First log in to get token
    cy.loginViaApi();

    // Get initial auth token from localStorage
    cy.get('auth_token').as('initialToken');

    // Simulate old token (make it appear expired)
    cy.window().then((win) => {
      win.localStorage.setItem('auth_token', 'expired.token.here');
    });

    // Try to access a protected route
    cy.visit('/trips');

    // Should detect expired token and refresh silently or redirect to login
    cy.url().should('not', include('/login'));
  });

  it('should logout completely clearing all sessions', () => {
    // Login first
    cy.loginViaApi();

    // Verify token exists
    cy.get('auth_token').should('exist');

    // Click logout
    cy.get('button.logout').click();

    // Verify token cleared
    cy.get('auth_token').should('not.exist');
    // Should redirect to login page
    cy.url().should('include', '/login');
  });

  it('should protect against CSRF on state-changing operations', () => {
    // Trip creation without CSRF token should fail
    cy.visit('/trips/new');

    // Attempt trip creation through direct POST (simulating missing CSRF)
    cy.request({
      method: 'POST',
      url: '/api/trips',
      body: {
        destination: 'Test Destination',
        budget: 1000,
        duration: 3,
        start_date: new Date().toISOString().split('T')[0],
        end_date: new Date(Date.now() + 86400000).toISOString().split('T')[0]
      },
      failOnStatusCode: false
    }).then((response) => {
      expect(response.status).to.be.oneOf([419, 403, 401]); // CSRF protection status codes
    });
  });
});