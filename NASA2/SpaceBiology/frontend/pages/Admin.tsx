import React from 'react';
import Navbar from '../components/Navbar';
import AdminTable from '../components/AdminTable';

type LogRow = { ts: string; route: string; response_time_ms: number; user?: string };

const columns = [
	{ key: 'ts', label: 'Timestamp', sortable: true },
	{ key: 'route', label: 'Route', sortable: true },
	{ key: 'response_time_ms', label: 'Latency (ms)', sortable: true },
	{ key: 'user', label: 'User', sortable: true }
] as const;

export const Admin: React.FC = () => {
	const [page, setPage] = React.useState(1);
	const rows: LogRow[] = [
		{ ts: '2025-10-03T12:00:00Z', route: '/ask', response_time_ms: 842, user: 'jane@lab.org' },
		{ ts: '2025-10-03T12:01:00Z', route: '/api/search', response_time_ms: 120 }
	];
	return (
		<>
			<Navbar />
			<main className="py-6">
				<h1 className="text-xl font-semibold mb-4">Admin Dashboard</h1>
				<AdminTable columns={columns as any} rows={rows} page={page} pageSize={20} total={100} onPageChange={setPage} onSearch={() => {}} />
			</main>
		</>
	);
};

export default Admin;



