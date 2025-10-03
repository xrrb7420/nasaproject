import React from 'react';

type ModalProps = {
	open: boolean;
	title?: string;
	onClose: () => void;
	children: React.ReactNode;
};

export const Modal: React.FC<ModalProps> = ({ open, title, onClose, children }) => {
	if (!open) return null;
	return (
		<div role="dialog" aria-modal="true" aria-label={title} className="fixed inset-0 z-50 flex items-center justify-center">
			<div className="absolute inset-0 bg-black/40" onClick={onClose} />
			<div className="relative w-full max-w-3xl bg-white rounded-lg shadow-2xl p-6">
				<div className="flex items-center justify-between">
					<h2 className="text-lg font-semibold">{title}</h2>
					<button className="btn btn-ghost" aria-label="Close" onClick={onClose}>✕</button>
				</div>
				<div className="mt-4">{children}</div>
			</div>
		</div>
	);
};

export default Modal;



