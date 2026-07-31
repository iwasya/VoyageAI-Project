import { useState } from 'react';
import { useRouter } from 'next/navigation';
import { Button } from '@/components/ui/button';
import { createTrip } from '@/services/apiService';

export default function TripForm({ onCreate }) {
  const router = useRouter();
  const [formData, setFormData] = useState({
    destination: '',
    budget: '',
    duration: '',
    start_date: '',
    end_date: '',
    interests: [],
  });
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');

  const handleSubmit = async (e) => {
    e.preventDefault();
    setLoading(true);
    try {
      await createTrip(formData);
      if (onCreate) onCreate();
      else router.push('/trips');
    } catch (err) {
      setError('Failed to create trip');
    } finally {
      setLoading(false);
    }
  };

  return (
    <form onSubmit={handleSubmit} className="space-y-4">
      <div>
        <label>Destination</label>
        <input
          type="text"
          value={formData.destination}
          onChange={(e) => setFormData({...formData, destination: e.target.value})}
          className="w-full p-2 border rounded"
          required
        />
      </div>
      <div>
        <label>Budget ($)</label>
        <input
          type="number"
          value={formData.budget}
          onChange={(e) => setFormData({...formData, budget: e.target.value})}
          className="w-full p-2 border rounded"
          required
        />
      </div>
      <div>
        <label>Duration (days)</label>
        <input
          type="number"
          value={formData.duration}
          onChange={(e) => setFormData({...formData, duration: e.target.value})}
          className="w-full p-2 border rounded"
          required
        />
      </div>
      <div>
        <label>Start Date</label>
        <input
          type="date"
          value={formData.start_date}
          onChange={(e) => setFormData({...formData, start_date: e.target.value})}
          className="w-full p-2 border rounded"
          required
        />
      </div>
      <div>
        <label>End Date</label>
        <input
          type="date"
          value={formData.end_date}
          onChange={(e) => setFormData({...formData, end_date: e.target.value})}
          className="w-full p-2 border rounded"
          required
        />
      </div>
      <Button type="submit" disabled={loading}>
        {loading ? 'Creating...' : 'Create Trip'}
      </Button>
      {error && <p className="text-red-500">{error}</p>}
    </form>
  );
}