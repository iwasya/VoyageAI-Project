import axios from 'axios';

const API_URL = process.env.NEXT_PUBLIC_API_URL || 'http://localhost:8000';

const api = axios.create({
  baseURL: API_URL,
  headers: {
    'Content-Type': 'application/json',
  },
});

// Add request interceptor to attach auth token
api.interceptors.request.use(config => {
  const token = localStorage.getItem('auth_token');
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

export const login = (credentials) => post('/auth/login', credentials);
export const register = (userData) => post('/auth/register', userData);
export const getTrips = () => get('/trips');
export const createTrip = (tripData) => post('/trips', tripData);
export const generateItinerary = (params) => post('/ai/generate', params);
export const chatWithAi = (message, conversationId) => post('/ai/chat', { message, conversation_id: conversationId });
export const getWeatherForecast = (location) => get(`/weather?location=${encodeURIComponent(location)}`);
export const getLocationRecommendations = (location, type) => get(`/maps?location=${encodeURIComponent(location)}&type=${type}`);
export const addExpense = (expenseData) => post('/expenses', expenseData);

function get(url) { return api.get(url); }
function post(url, data) { return api.post(url, data); }

export default api;