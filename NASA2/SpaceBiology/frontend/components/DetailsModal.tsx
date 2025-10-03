import React from 'react';
import { Modal, Button, Badge } from '../ui';

type Props = {
	open: boolean;
	data?: {
		title: string;
		abstract?: string;
		url?: string;
	};
	onClose: () => void;
	onLocalSummary: () => void;
	onAISummary: () => void;
};

export const DetailsModal: React.FC<Props> = ({ open, data, onClose, onLocalSummary, onAISummary }) => (
	<Modal open={open} onClose={onClose} title={data?.title || 'Details'}>
		<p className="text-sm text-neutral-700">{data?.abstract}</p>
		<div className="mt-4 flex flex-wrap gap-2">
			<Button variant="secondary" onClick={onLocalSummary}>Local Summary</Button>
			<Button variant="primary" onClick={onAISummary}>AI Summary</Button>
			{data?.url && (
				<a className="btn btn-ghost" href={data.url} target="_blank" rel="noopener">Open PMC</a>
			)}
		</div>
	</Modal>
);

export default DetailsModal;



