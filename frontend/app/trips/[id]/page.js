'use client';

import { useState, useEffect } from 'react';
import Link from 'next/link';
import { Button } from '@/components/ui/button';
import ExpenseTracker from '@/components/ExpenseTracker';

export default function TripDetailPage({ params }) {
  const [trip, setTrip] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    // Fetch trip data by ID
    // In a real app, you'd call an API endpoint
    const fetchTrip = async () => {
      // Simulate API call
      await new Promise(resolve => setTimeout(resolve, 500));
      setTrip({
        id: params.id,
        destination: 'Tokyo',
        budget: 3000,
        duration: 7,
        start_date: '2026-08-15',
        end_date: '2026-08-22',
        user_id: 1,
      });
      setLoading(false);
    };
    fetchTrip();
  }, [params.id]);

  if (loading) return <div>Loading...</div>;
  if (!trip) return <div>Trip not found</div>;

  return (
    <div className="max-w-7xl mx-auto">
      <Link href="/trips" className="mb-4 inline-block text-blue-600 hover:text-blue-800">
        ← Back to Trips
      </Link>

      <div className="grid lg:grid-cols-2 gap-8">
        <div>
          <h2 className="text-3xl font-bold mb-6">{trip.destination}</h2>
          <div className="bg-white p-6 rounded-lg shadow space-y-3">
            <p><strong>Budget:</strong> $ {trip.budget.toLocaleString()}</p>
            <p><strong>Duration:</strong> {trip.duration} days</p>
            <p><strong>Travel Period:</strong> {new Date(trip.start_date).toLocaleDateString()} – {new Date(trip.end_date).toLocaleDateString()}</p>
          </div>

          <div className="mt-6 bg-white p-6 rounded-lg shadow">
            <h3 className="text-xl font-semibold mb-4">Itinerary Preview</h3>
            <p className="text-gray-600">AI-generated itinerary would appear here based on destination, budget, and interests.</p>
          </div>
        </div>

        <div>
          <ExpenseTracker tripId={trip.id} />
        </div>
      </div>
    </div>
  );
}