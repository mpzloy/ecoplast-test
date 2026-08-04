import {dir} from '../gulp-config/path.js'
import {plugins} from '../gulp-config/plugins.js'

export const taskFont = () => {
  return app.gulp.src(dir.fonts.src)
    .pipe(plugins.changed(dir.fonts.build))
    .pipe(app.gulp.dest(dir.fonts.build))
}