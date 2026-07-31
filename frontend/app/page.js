import Link from 'next/link';
import { Button } from '@/components/ui/button';

export default function Home() {
  return (
    <div className="max-w-7xl mx-auto">
      <section className="text-center py-12">
        <h1 className="text-4xl font-bold mb-4">Welcome to VoyageAI</h1>
        <p className="text-xl text-gray-600 mb-8">
          Your AI-powered travel planning companion
        </p>
        <Link href="/trips/new">
          <Button>Create Your First Trip</Button>
        </Link>
      </section>

      <section className="grid md:grid-cols-3 gap-8 mt-16">
        <div className="bg-white p-6 rounded-lg shadow">
          <h2 className="text-2xl font-semibold mb-2">🎯 Smart Itinerary</h2>
          <p className="text-gray-600">AI generates personalized travel plans based on your preferences and budget.</p>
        </div>
        <div className="bg-white p-6 rounded-lg shadow">
          <h2 className="text-2xl font-semibold mb-2">💰 Budget Tracker</h2>
          <p className="text-gray-600">Monitor your expenses and stay within budget throughout your trip.</p>
        </div>
        <div className="bg-white p-6 rounded-lg shadow">
          <h2 className="text-2xl font-semibold mb-2">🌍 Local Insights</h2>
          <p className="text-gray-600">Discover nearby attractions, restaurants, and weather information.</p>
        </div>
      </section>
    </div>
  );
}