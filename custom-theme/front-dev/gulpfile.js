import gulp from 'gulp'
import {plugins} from './gulp-config/plugins.js'
import {dir} from './gulp-config/path.js'

import {taskSass} from './gulp-tasks/style.js'
import {taskJs} from './gulp-tasks/js.js'
import {taskFont} from './gulp-tasks/fonts.js'
import {serve} from './gulp-tasks/serve.js'
import {taskSvg} from './gulp-tasks/svg.js'
import {taskClear} from './gulp-tasks/clear.js'
import {taskSvgIconSymbols} from './gulp-tasks/svgSymbols.js'
import {taskImage} from './gulp-tasks/image.js'

const isProd = process.argv.includes('--prod')

global.app = {
  gulp,
  dir,
  plugins,
  isProd
}

gulp.task(taskSass)
gulp.task(taskJs)
gulp.task(taskImage)
gulp.task(taskFont)
gulp.task(taskSvg)
gulp.task(taskSvgIconSymbols)
gulp.task(taskClear)

gulp.task('watchers', () => {
  gulp.watch(dir.php.build).on('change', plugins.browserSync.reload)

  gulp.watch([dir.style.watcher], gulp.series(taskSass))

  gulp.watch(dir.js.watcher, gulp.series(taskJs))
  gulp.watch(dir.js.build).on('change', plugins.browserSync.reload)

  gulp.watch(dir.images.src, gulp.series(taskImage))
  gulp.watch(dir.images.build).on('change', plugins.browserSync.reload)

  gulp.watch(dir.svg.src, gulp.series(taskSvg))
  gulp.watch(dir.svg.build).on('change', plugins.browserSync.reload)

  gulp.watch(dir.svg.src, gulp.series(taskSvgIconSymbols))
  gulp.watch(dir.svg.build).on('change', plugins.browserSync.reload)

  gulp.watch(dir.fonts.src, gulp.series(taskFont))
})

gulp.task('prod', gulp.series(taskClear, gulp.parallel(taskSass, taskJs, taskImage, taskSvgIconSymbols, taskFont, taskSvg)))
gulp.task('dev', gulp.series('prod', gulp.parallel('watchers', serve)))

