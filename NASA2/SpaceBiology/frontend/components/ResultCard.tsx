import React from 'react';
import { Card, Button, Badge } from '../ui';

type Props = {
	pmcid: string;
	title: string;
	year?: number;
	journal?: string;
	highlights?: string[];
	bookmarked?: boolean;
	onOpenDetails: () => void;
	onToggleBookmark: () => void;
};

export const ResultCard: React.FC<Props> = ({ title, year, journal, highlights = [], bookmarked, onOpenDetails, onToggleBookmark }) => {
	return (
		<Card className="group">
			<h4 className="font-medium text-neutral-900">{title}</h4>
			{highlights.length > 0 && (
				<p className="text-sm text-neutral-700 mt-1 line-clamp-2">{highlights[0]}</p>
			)}
			<div className="flex items-center justify-between mt-3 text-xs text-neutral-600">
				<span>{year ? `${year} · ` : ''}{journal}</span>
				<div className="flex items-center gap-2">
					<Button variant="secondary" size="sm" onClick={onOpenDetails}>Details</Button>
					<Button variant="ghost" size="sm" aria-pressed={bookmarked} aria-label="Bookmark" onClick={onToggleBookmark}>
						{bookmarked ? '★' : '☆'}
					</Button>
				</div>
			</div>
		</Card>
	);
};

export default ResultCard;



