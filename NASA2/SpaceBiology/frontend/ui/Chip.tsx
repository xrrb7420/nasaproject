import React from 'react';

type ChipProps = {
	selected?: boolean;
	children: React.ReactNode;
	onClick?: () => void;
	ariaLabel?: string;
};

export const Chip: React.FC<ChipProps> = ({ selected, children, onClick, ariaLabel }) => {
	return (
		<button
			className={`chip ${selected ? 'chip-selected' : ''}`}
			aria-pressed={selected}
			aria-label={ariaLabel}
			onClick={onClick}
		>
			{children}
		</button>
	);
};

export default Chip;



