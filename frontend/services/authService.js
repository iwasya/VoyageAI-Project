import api from './apiService';

export const registerUser = async (userData) => {
  const response = await api.post('/auth/register', userData);
  localStorage.setItem('auth_token', response.data.token);
  return response.data;
};

export const loginUser = async (credentials) => {
  const response = await api.post('/auth/login', credentials);
  localStorage.setItem('auth_token', response.data.token);
  return response.data;
};

export const logoutUser = () => {
  localStorage.removeItem('auth_token');
  window.location.href = '/login';
};

export const getCurrentUser = async () => {
  const response = await api.get('/api/user');
  return response.data;
};

export const isAuthenticated = () => !!localStorage.getItem('auth_token');