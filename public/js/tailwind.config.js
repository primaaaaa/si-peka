/**
 * SiPeka Design System - Tailwind CSS Configuration
 * Design tokens, colors, custom fonts, and shadows configuration
 */
tailwind.config = {
    darkMode: false,
    theme: {
        extend: {
            colors: {
                bg: 'var(--bg)',
                panel: 'var(--panel)',
                ink: 'var(--ink)',
                mut: 'var(--mut)',
                line: 'var(--line)',
                acc: 'var(--acc)',
                sun: 'var(--sun)',
                grn: 'var(--grn)',
                surface: 'var(--surface)',
            },
            fontFamily: {
                head: ['"Plus Jakarta Sans"', '-apple-system', 'BlinkMacSystemFont', '"Segoe UI"', 'Roboto', 'sans-serif'],
                sans: ['"Plus Jakarta Sans"', '-apple-system', 'BlinkMacSystemFont', '"Segoe UI"', 'Roboto', 'sans-serif']
            },
            boxShadow: {
                'subtle': '0 1px 3px 0 rgba(0, 0, 0, 0.04), 0 1px 2px -1px rgba(0, 0, 0, 0.03)',
                'elevated': '0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.03)',
            }
        }
    }
};
