import React from 'react';
import { Button } from '../ui';

export const Navbar: React.FC = () => {
	return (
		<header className="site">
			<nav className="max-w-7xl mx-auto px-4 h-14 flex items-center justify-between">
				<a className="flex items-center gap-2" href="/" aria-label="SpaceBiology Home">
					<img src="/assets/img/logo.png" alt="SpaceBiology" className="h-6 w-6" />
					<span className="font-semibold text-neutral-900">SpaceBiology</span>
				</a>
				<div className="flex items-center gap-3">
					<a className="text-sm hover:underline" href="#bookmarks">Bookmarks</a>
					<Button variant="primary" size="sm">Sign in</Button>
				</div>
			</nav>
		</header>
	);
};

export default Navbar;



