var gulp         = require('gulp');
var plumber      = require('gulp-plumber');
// config
var config       = require('../../config/vendor');


/**
 * Move Vendor to
 * the built theme
 *
 */
module.exports = function () {
	return gulp.src(config.paths.src)
		.pipe(plumber())

		.pipe(gulp.dest(config.paths.dest));
};
