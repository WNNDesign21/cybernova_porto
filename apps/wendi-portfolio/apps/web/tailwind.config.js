/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    "./src/pages/**/*.{js,ts,jsx,tsx,mdx}",
    "./src/components/**/*.{js,ts,jsx,tsx,mdx}",
    "./src/app/**/*.{js,ts,jsx,tsx,mdx}",
    "./src/canvas/**/*.{js,ts,jsx,tsx,mdx}",
  ],
  theme: {
    extend: {
      colors: {
        obsidian: "#050505",
        graphite: "#161616",
        gypsum: "#EDEDED",
        dimGypsum: "#8A8A8A",
      },
      fontFamily: {
        mono: ["Courier New", "Courier", "monospace"],
        sans: ["Inter", "system-ui", "sans-serif"],
      },
      letterSpacing: {
        ultra: "0.25em",
        monolith: "0.4em",
      },
    },
  },
  plugins: [],
};
