import { describe, it, beforeEach, afterEach } from 'vitest';
import { expect } from 'vitest';
import apiService from '@/services/apiService';

describe('apiService', () => {
  let mockFetch;

  beforeEach(() => {
    mockFetch = global.fetch = jest.fn();
  });

  afterEach(() => {
    mockFetch.mockClear();
  });

  it('should authenticate requests with token', async () => {
    global.localStorage = { getItem: jest.fn().mockReturnValue('test-token') };

    await apiService.get('/trips');

    expect(mockFetch).toHaveBeenCalledWith('/trips', {
      headers: { Authorization: 'Bearer test-token' }
    });
  });

  it('should format request body correctly on POST', async () => {
    mockFetch.mockResolvedValueOnce({ json: () => ({}) });

    await apiService.post('/trips', { destination: 'Tokyo', budget: 1000 });

    expect(mockFetch).toHaveBeenCalledWith('/trips', {
      method: 'POST',
      body: JSON.stringify({ destination: 'Tokyo', budget: 1000 })
    });
  });

  it('should throw error on failed API response', async () => {
    mockFetch.mockResolvedValueOnce({ ok: false, status: 500 });

    await expect(apiService.get('/trips')).rejects.toThrow();
  });
});