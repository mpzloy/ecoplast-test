import {dir} from '../gulp-config/path.js'
import {plugins} from '../gulp-config/plugins.js'
import {bs} from '../build-settings.js'

import * as dartSass from 'sass'
import gulpSass from 'gulp-sass'
import autoprefixer from 'gulp-autoprefixer'
import gcmq from 'gulp-group-css-media-queries'
import cleanCSS from 'gulp-clean-css'
import sourceMaps from 'gulp-sourcemaps'

const sass = gulpSass(dartSass)
const defaultStyleSrc = [dir.style.src]

const style = (srcPath, buildPath) => {
    return app.gulp.src(srcPath)
        .pipe(plugins.gulpIf(!app.isProd, sourceMaps.init()))
        .pipe(sass({silenceDeprecations: ['legacy-js-api']}).on('error', sass.logError))
        .pipe(gcmq())
        .pipe(autoprefixer({cascade: false}))
        .pipe(plugins.gulpIf(app.isProd, cleanCSS({level: 2})))
        .pipe(plugins.gulpIf(!app.isProd, sourceMaps.write()))
        .pipe(app.gulp.dest(buildPath))
        .pipe(plugins.browserSync.stream())
}

export const taskSass = async () => {
    style(defaultStyleSrc, dir.style.build)
}