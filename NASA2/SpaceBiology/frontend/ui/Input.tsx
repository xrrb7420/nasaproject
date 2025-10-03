import React from 'react';

type InputProps = React.InputHTMLAttributes<HTMLInputElement> & {
	label?: string;
	id?: string;
};

export const Input: React.FC<InputProps> = ({ label, id, className = '', ...props }) => {
	const inputId = id || React.useId();
	return (
		<label className="block">
			{label && <span className="mb-1 block text-sm text-neutral-700">{label}</span>}
			<input id={inputId} className={`input ${className}`} {...props} />
		</label>
	);
};

export default Input;



