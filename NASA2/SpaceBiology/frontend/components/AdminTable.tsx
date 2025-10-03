import React from 'react';

type Column<T> = { key: keyof T; label: string; sortable?: boolean };

type Props<T> = {
	columns: Column<T>[];
	rows: T[];
	page: number;
	pageSize: number;
	total: number;
	onPageChange: (page: number) => void;
	onSearch: (q: string) => void;
};

export function AdminTable<T extends Record<string, any>>({ columns, rows, page, pageSize, total, onPageChange, onSearch }: Props<T>) {
	const [q, setQ] = React.useState('');
	const [sortKey, setSortKey] = React.useState<keyof T | null>(null);
	const [sortDir, setSortDir] = React.useState<'asc' | 'desc'>('asc');

	const sorted = React.useMemo(() => {
		if (!sortKey) return rows;
		return [...rows].sort((a, b) => {
			const av = a[sortKey];
			const bv = b[sortKey];
			if (av === bv) return 0;
			return (av > bv ? 1 : -1) * (sortDir === 'asc' ? 1 : -1);
		});
	}, [rows, sortKey, sortDir]);

	return (
		<div className="card p-4">
			<div className="flex items-center justify-between mb-3">
				<input className="input w-64" placeholder="Search…" value={q} onChange={(e) => setQ(e.currentTarget.value)} onKeyDown={(e) => { if (e.key === 'Enter') onSearch(q); }} />
			</div>
			<div className="overflow-auto">
				<table className="min-w-full text-sm">
					<thead className="text-left text-neutral-700">
						<tr>
							{columns.map(c => (
								<th key={String(c.key)} className="py-2 border-b">
									<button className="hover:underline" onClick={() => {
										if (sortKey === c.key) setSortDir(d => d === 'asc' ? 'desc' : 'asc');
										else { setSortKey(c.key); setSortDir('asc'); }
									}} aria-sort={sortKey === c.key ? (sortDir === 'asc' ? 'ascending' : 'descending') : 'none'}>
										{c.label}
									</button>
								</th>
							))}
						</tr>
					</thead>
					<tbody>
						{sorted.map((r, i) => (
							<tr key={i} className="border-b last:border-0">
								{columns.map(c => (
									<td key={String(c.key)} className="py-2 pr-4">{String(r[c.key] ?? '')}</td>
								))}
							</tr>
						))}
					</tbody>
				</table>
			</div>
			<div className="flex items-center justify-end gap-2 mt-3">
				<span className="text-xs text-neutral-600">Page {page} of {Math.max(1, Math.ceil(total / pageSize))}</span>
				<button className="btn btn-secondary" disabled={page <= 1} onClick={() => onPageChange(page - 1)}>Prev</button>
				<button className="btn btn-secondary" disabled={page >= Math.ceil(total / pageSize)} onClick={() => onPageChange(page + 1)}>Next</button>
			</div>
		</div>
	);
}

export default AdminTable;



