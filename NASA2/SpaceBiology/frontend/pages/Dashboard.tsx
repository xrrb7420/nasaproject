import React from 'react';
import Navbar from '../components/Navbar';
import SearchBar from '../components/SearchBar';
import FilterPanel from '../components/FilterPanel';
import ResultCard from '../components/ResultCard';
import DetailsModal from '../components/DetailsModal';
import ChartsPanel from '../components/ChartsPanel';
import Chatbot from '../components/Chatbot';

const mockFacets = [
	{ key: 'organism', label: 'Organism', options: [ { label: 'Arabidopsis', value: 'arabidopsis' }, { label: 'Mouse', value: 'mouse' } ] },
	{ key: 'mission', label: 'Mission', options: [ { label: 'ISS', value: 'iss' }, { label: 'Shuttle', value: 'shuttle' } ] }
];

export const Dashboard: React.FC = () => {
	const [q, setQ] = React.useState('');
	const [selected, setSelected] = React.useState<Record<string, string[]>>({});
	const [detailsOpen, setDetailsOpen] = React.useState(false);
	
	return (
		<>
			<Navbar />
			<main id="main" className="py-6">
				<section className="mb-4"><SearchBar value={q} onChange={setQ} onSubmit={() => {}} /></section>
				<div className="grid grid-cols-12 gap-6">
					<aside className="col-span-12 md:col-span-3 xl:col-span-3">
						<div className="card p-4">
							<FilterPanel facets={mockFacets} selected={selected} onChange={(k, v) => setSelected(s => ({ ...s, [k]: v }))} />
						</div>
					</aside>
					<section className="col-span-12 md:col-span-6 xl:col-span-6 space-y-3">
						<ResultCard pmcid="PMC1" title="Microgravity Effects on Plant Root Development" year={2023} journal="Space Biology Journal" highlights={["…root development under microgravity…"]} onOpenDetails={() => setDetailsOpen(true)} onToggleBookmark={() => {}} />
						<ResultCard pmcid="PMC2" title="Omics in ISS" year={2021} journal="SBJ" highlights={["…ISS omics…"]} onOpenDetails={() => setDetailsOpen(true)} onToggleBookmark={() => {}} />
					</section>
					<aside className="col-span-12 md:col-span-3 xl:col-span-3">
						<ChartsPanel byYear={[{ label: '2021', value: 24 }, { label: '2022', value: 40 }, { label: '2023', value: 60 }]} organisms={[{ label: 'Mouse', value: 80 }, { label: 'Arabidopsis', value: 65 }]} />
					</aside>
				</div>
			</main>
			<DetailsModal open={detailsOpen} data={{ title: 'Microgravity Effects on Plant Root Development', abstract: 'Abstract lorem ipsum…', url: '#' }} onClose={() => setDetailsOpen(false)} onLocalSummary={() => {}} onAISummary={() => {}} />
			<Chatbot messages={[]} onAsk={() => {}} />
		</>
	);
};

export default Dashboard;



