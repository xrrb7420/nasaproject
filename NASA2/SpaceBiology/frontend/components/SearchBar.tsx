import React from 'react';
import { Button, Input } from '../ui';

type Props = { value: string; onChange: (v: string) => void; onSubmit: () => void; isLoading?: boolean };

export const SearchBar: React.FC<Props> = ({ value, onChange, onSubmit, isLoading }) => (
	<form role="search" className="w-full" aria-label="Search publications" onSubmit={(e) => { e.preventDefault(); onSubmit(); }}>
		<div className="relative">
			<Input
				value={value}
				onChange={(e) => onChange(e.currentTarget.value)}
				placeholder="Search publications, authors, missions…"
			/>
			<Button type="submit" className="absolute right-2 top-1.5" disabled={isLoading}>
				{isLoading ? 'Searching…' : 'Search'}
			</Button>
		</div>
	</form>
);

export default SearchBar;



