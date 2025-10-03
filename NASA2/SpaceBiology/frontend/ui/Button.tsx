import React from 'react';

type ButtonProps = React.ButtonHTMLAttributes<HTMLButtonElement> & {
	variant?: 'primary' | 'secondary' | 'ghost';
	size?: 'sm' | 'md' | 'lg';
};

const sizeClass: Record<NonNullable<ButtonProps['size']>, string> = {
	sm: 'px-2 py-1 text-xs',
	md: 'px-3 py-2 text-sm',
	lg: 'px-4 py-3 text-base'
};

const variantClass: Record<NonNullable<ButtonProps['variant']>, string> = {
	primary: 'btn btn-primary',
	secondary: 'btn btn-secondary',
	ghost: 'btn btn-ghost'
};

export const Button: React.FC<ButtonProps> = ({ variant = 'primary', size = 'md', className = '', ...props }) => {
	return (
		<button className={`${variantClass[variant]} ${sizeClass[size]} ${className}`} {...props} />
	);
};

export default Button;



