import React from 'react';
import { Skeleton } from '../ui';

type SeriesPoint = { label: string; value: number };

type Props = {
	byYear: SeriesPoint[];
	organisms: SeriesPoint[];
	isLoading?: boolean;
};

export const ChartsPanel: React.FC<Props> = ({ byYear, organisms, isLoading }) => {
	if (isLoading) {
		return (
			<div className="space-y-4">
				<div className="card p-4"><Skeleton className="h-32 w-full" /></div>
				<div className="card p-4"><Skeleton className="h-32 w-full" /></div>
			</div>
		);
	}
	return (
		<div className="space-y-4">
			<div className="card p-4">
				<h3 className="text-sm font-semibold mb-2">Publications by Year</h3>
				<ul className="grid grid-cols-5 gap-2">
					{byYear.map((p) => (
						<li key={p.label} className="flex flex-col items-center">
							<div className="w-4 bg-primary rounded-t-md transition-all" style={{ height: Math.max(4, p.value) }} />
							<span className="text-xs mt-1 text-neutral-600">{p.label}</span>
						</li>
					))}
				</ul>
			</div>
			<div className="card p-4">
				<h3 className="text-sm font-semibold mb-2">Top Organisms</h3>
				<ul className="space-y-1">
					{organisms.map((p) => (
						<li key={p.label} className="flex items-center gap-2">
							<div className="h-2 bg-secondary rounded-full" style={{ width: `${Math.min(100, p.value)}%` }} />
							<span className="text-xs text-neutral-600">{p.label}</span>
						</li>
					))}
				</ul>
			</div>
		</div>
	);
};

export default ChartsPanel;



