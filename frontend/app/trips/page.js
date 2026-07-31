'use client';

import { useState, useEffect } from 'react';
import Link from 'next/link';
import { Button } from '@/components/ui/button';
import { getTrips } from '@/services/apiService';

export default function TripsPage() {
  const [trips, setTrips] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const fetchTrips = async () => {
      try {
        const response = await getTrips();
        setTrips(response.data || []);
      } catch (err) {
        console.error('Failed to fetch trips');
      } finally {
        setLoading(false);
      }
    };
    fetchTrips();
  }, []);

  if (loading) return <div>Loading...</div>;

  return (
    <div className="max-w-7xl mx-auto">
      <div className="flex justify-between items-center mb-8">
        <h2 className="text-3xl font-bold">My Trips</h2>
        <Link href="/trips/new">
          <Button>New Trip</Button>
        </Link>
      </div>

      {trips.length === 0 ? (
        <p className="text-gray-600">No trips yet. Create one to get started!</p>
      ) : (
        <div className="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
          {trips.map(trip => (
            <div key={trip.id} className="bg-white p-6 rounded-lg shadow hover:shadow-md transition-shadow">
              <h3 className="text-xl font-semibold mb-2">{trip.destination}</h3>
              <p className="text-gray-600 mb-1">Budget: ${trip.budget}</p>
              <p className="text-gray-600 mb-1">Duration: {trip.duration} days</p>
              <p className="text-gray-500 text-sm">
                {new Date(trip.start_date).toLocaleDateString()} – {new Date(trip.end_date).toLocaleDateString()}
              </p>
              <Link href={`/trips/${trip.id}`} className="mt-4 inline-block text-blue-600 hover:text-blue-800">
                View Details →
              </Link>
            </div>
          ))}
        </div>
      )}
    </div>
  );
}