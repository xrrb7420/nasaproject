/** @type {import('tailwindcss').Config} */
module.exports = {
	content: [
		"./**/*.{html,js,ts,tsx}",
	],
	theme: {
		extend: {
			colors: {
				primary: {
					DEFAULT: "#0057FF",
					600: "#1B4ED8",
					400: "#5B7CFF"
				},
				secondary: "#22A699",
				accent: "#F59E0B",
				background: "#F7F9FC",
				surface: "#FFFFFF",
				neutral: {
					900: "#0F172A",
					700: "#334155",
					500: "#64748B",
					300: "#CBD5E1"
				},
				success: "#16A34A",
				error: "#DC2626",
				warn: "#D97706"
			},
			boxShadow: {
				sm: "0 1px 2px rgba(0,0,0,.06)",
				md: "0 8px 24px rgba(0,0,0,.12)"
			},
			borderRadius: {
				md: "8px",
				lg: "12px"
			},
			fontFamily: {
				sans: ["Inter", "Roboto", "system-ui", "-apple-system", "Segoe UI", "Arial", "sans-serif"]
			}
		}
	}
};



