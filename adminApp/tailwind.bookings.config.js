// The public booking journey: the admin theme, scanned over the Bookings front-end sources only.
// bk-sm/md/lg key off the block's own width (set by App's ResizeObserver), not the viewport,
// because a theme's content column is often far narrower than the screen.
module.exports = {
	presets: [require('./tailwind.config.js')],
	// Plus the shared Bookings primitives and icons the public screens reuse.
	content: [
		'./src/bookingsFront/**/*.{ts,tsx}',
		'./src/blocks/bookings/**/*.{ts,tsx}',
		'./src/components/Pages/PageBookings/components/ui.tsx',
		'./src/components/Icons/index.tsx'
	],
	plugins: [
		function ({addVariant}) {
			addVariant('bk-sm', ['.ngg-bk-sm &', '.ngg-bk-md &', '.ngg-bk-lg &']);
			addVariant('bk-md', ['.ngg-bk-md &', '.ngg-bk-lg &']);
			addVariant('bk-lg', '.ngg-bk-lg &');
		}
	]
};
