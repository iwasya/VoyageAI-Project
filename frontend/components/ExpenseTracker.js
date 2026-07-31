import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { addExpense } from '@/services/apiService';

export default function ExpenseTracker({ tripId }) {
  const [expense, setExpense] = useState({ category: '', amount: '' });
  const [expenses, setExpenses] = useState([]);
  const [loading, setLoading] = useState(false);

  const handleAddExpense = async (e) => {
    e.preventDefault();
    if (!expense.category || !expense.amount) return;

    setLoading(true);
    try {
      await addExpense({ tripId, ...expense });
      setExpenses([...expenses, { ...expense, id: Date.now() }]);
      setExpense({ category: '', amount: '' });
    } catch (err) {
      console.error('Failed to add expense');
    } finally {
      setLoading(false);
    }
  };

  const totalExpenses = expenses.reduce((sum, exp) => sum + parseFloat(exp.amount), 0);

  return (
    <div className="bg-white p-6 rounded-lg shadow">
      <h3 className="text-xl font-semibold mb-4">Expense Tracker</h3>
      <form onSubmit={handleAddExpense} className="space-y-4">
        <div>
          <label>Category</label>
          <input
            type="text"
            value={expense.category}
            onChange={(e) => setExpense({...expense, category: e.target.value})}
            className="w-full p-2 border rounded"
            required
            placeholder="Food, Transport, Accommodation"
          />
        </div>
        <div>
          <label>Amount ($)</label>
          <input
            type="number"
            value={expense.amount}
            onChange={(e) => setExpense({...expense, amount: e.target.value})}
            className="w-full p-2 border rounded"
            required
            step="0.01"
          />
        </div>
        <Button type="submit" disabled={loading}>
          Add Expense
        </Button>
      </form>

      <div className="mt-6">
        <h4 className="font-semibold mb-2">Expenses:</h4>
        <ul className="space-y-1 max-h-40 overflow-y-auto">
          {expenses.map(exp => (
            <li key={exp.id} className="flex justify-between text-sm">
              <span>{exp.category}</span>
              <span>${parseFloat(exp.amount).toFixed(2)}</span>
            </li>
          ))}
        </ul>
        <div className="mt-4 pt-4 border-t">
          <p className="font-semibold">
            Total Spent: $ {totalExpenses.toFixed(2)}
          </p>
        </div>
      </div>
    </div>
  );
}