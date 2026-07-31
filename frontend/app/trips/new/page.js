'use client';

import { useState } from 'react';
import { useRouter } from 'next/navigation';
import { Button } from '@/components/ui/button';
import TripForm from '@/components/TripForm';

export default function NewTripPage() {
  const router = useRouter();

  const handleCreate = () => {
    router.push('/trips');
  };

  return (
    <div className="max-w-2xl mx-auto">
      <h2 className="text-3xl font-bold mb-6">Create New Trip</h2>
      <TripForm onCreate={handleCreate} />
    </div>
  );
}