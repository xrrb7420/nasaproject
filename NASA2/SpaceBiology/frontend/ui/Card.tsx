import React from 'react';

type CardProps = {
	children: React.ReactNode;
	className?: string;
};

export const Card: React.FC<CardProps> = ({ children, className = '' }) => {
	return <div className={`card card-hover p-4 ${className}`}>{children}</div>;
};

export default Card;



