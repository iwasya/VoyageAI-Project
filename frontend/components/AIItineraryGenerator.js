import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { generateItinerary } from '@/services/apiService';

export default function AIItineraryGenerator({ onGenerate }) {
  const [params, setParams] = useState({
    destination: '',
    budget: '',
    duration: '',
    interests: [],
  });
  const [loading, setLoading] = useState(false);
  const [itinerary, setItinerary] = useState(null);

  const handleSubmit = async (e) => {
    e.preventDefault();
    setLoading(true);
    try {
      const response = await generateItinerary(params);
      setItinerary(response.data);
      if (onGenerate) onGenerate(response.data);
    } catch (err) {
      console.error('Failed to generate itinerary');
    } finally {
      setLoading(false);
    }
  };

  const handleInterestChange = (interest) => {
    setParams(prev => {
      const updated = prev.interests.includes(interest)
        ? prev.interests.filter(i => i !== interest)
        : [...prev.interests, interest];
      return { ...prev, interests: updated };
    });
  };

  return (
    <div className="bg-white p-6 rounded-lg shadow">
      <h3 className="text-xl font-semibold mb-4">AI Itinerary Generator</h3>
      <form onSubmit={handleSubmit} className="space-y-4">
        <div>
          <label>Destination</label>
          <input
            type="text"
            value={params.destination}
            onChange={(e) => setParams({...params, destination: e.target.value})}
            className="w-full p-2 border rounded"
            required
          />
        </div>
        <div>
          <label>Budget ($)</label>
          <input
            type="number"
            value={params.budget}
            onChange={(e) => setParams({...params, budget: e.target.value})}
            className="w-full p-2 border rounded"
            required
          />
        </div>
        <div>
          <label>Duration (days)</label>
          <input
            type="number"
            value={params.duration}
            onChange={(e) => setParams({...params, duration: e.target.value})}
            className="w-full p-2 border rounded"
            required
          />
        </div>
        <div>
          <label>Interests (select all that apply)</label>
          <div className="grid grid-cols-2 gap-2">
            {['Sightseeing', 'Food', 'Shopping', 'Nature', 'History', 'Adventure'].map(interest => (
              <label key={interest} className="flex items-center space-x-2 cursor-pointer">
                <input
                  type="checkbox"
                  checked={params.interests.includes(interest)}
                  onChange={() => handleInterestChange(interest)}
                  className="rounded"
                />
                <span>{interest}</span>
              </label>
            ))}
          </div>
        </div>
        <Button type="submit" disabled={loading}>
          {loading ? 'Generating...' + '' : 'Generate Itinerary'}
        </Button>
      </form>

      {itinerary && (
        <div className="mt-6 p-4 bg-gray-50 rounded">
          <h4 className="font-semibold mb-2">Generated Itinerary:</h4>
          <pre className="whitespace-pre-wrap text-sm">{JSON.stringify(itinerary, null, 2)}</pre>
        </div>
      )}
    </div>
  );
}