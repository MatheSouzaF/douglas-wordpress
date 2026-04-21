const gulp = require('gulp');
const plumber = require('gulp-plumber');
const browserSync = require('browser-sync');
const webp = require('gulp-webp');

// config
const config = require('../../config/images');


/**
 * Move Images to
 * the built theme
 *
 */
module.exports = function () {
	return gulp.src(config.paths.src)
		.pipe(plumber())
		.pipe(webp({ quality: 90 }))
		.pipe(gulp.dest(config.paths.dest))
		.on('end', browserSync.reload);
};
