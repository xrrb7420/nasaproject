import React from 'react';
import { Chip } from '../ui';

type FacetOption = { label: string; value: string };
type Facet = { key: string; label: string; options: FacetOption[] };

type Props = {
	facets: Facet[];
	selected: Record<string, string[]>;
	onChange: (key: string, values: string[]) => void;
};

export const FilterPanel: React.FC<Props> = ({ facets, selected, onChange }) => {
	return (
		<aside aria-label="Filters" className="space-y-6">
			{facets.map((f) => (
				<section key={f.key}>
					<h3 className="text-sm font-semibold mb-2">{f.label}</h3>
					<div className="flex flex-wrap gap-2">
						{f.options.map((o) => {
							const list = selected[f.key] || [];
							const isSelected = list.includes(o.value);
							return (
								<Chip
									key={o.value}
									selected={isSelected}
									onClick={() => {
										const next = isSelected ? list.filter(v => v !== o.value) : [...list, o.value];
										onChange(f.key, next);
									}}
								>
									{o.label}
								</Chip>
							);
						})}
					</div>
				</section>
			))}
		</aside>
	);
};

export default FilterPanel;



