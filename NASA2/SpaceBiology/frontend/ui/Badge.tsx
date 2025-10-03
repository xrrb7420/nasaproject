import React from 'react';

type BadgeProps = { children: React.ReactNode; color?: 'neutral' | 'success' | 'warn' | 'error' };

const map: Record<NonNullable<BadgeProps['color']>, string> = {
	neutral: 'bg-neutral-100 text-neutral-700',
	success: 'bg-green-100 text-green-800',
	warn: 'bg-yellow-100 text-yellow-800',
	error: 'bg-red-100 text-red-800'
};

export const Badge: React.FC<BadgeProps> = ({ children, color = 'neutral' }) => (
	<span className={`badge ${map[color]}`}>{children}</span>
);

export default Badge;



