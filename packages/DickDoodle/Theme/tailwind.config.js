/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './src/Resources/**/*.blade.php',
        '../Studio/src/Resources/**/*.blade.php',
        '../../Webkul/Shop/src/Resources/**/*.blade.php',
        '../../Webkul/Shop/src/Resources/**/*.js',
    ],
    theme: {
        container: { center: true, padding: { DEFAULT: '20px' } },
        screens: { sm: '525px', md: '768px', lg: '1024px', xl: '1240px', '2xl': '1440px', 1180: '1180px', 1060: '1060px', 991: '991px', 868: '868px' },
        extend: {
            colors: { navyBlue: '#000080', lightOrange: '#ffe9a9', darkGreen: '#0a740a', darkBlue: '#0000ee', darkPink: '#cc0000' },
            fontFamily: { poppins: ['Arial', 'sans-serif'], dmserif: ['Times New Roman', 'serif'] },
        },
    },
    plugins: [],
};
