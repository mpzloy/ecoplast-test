import {dir} from '../gulp-config/path.js'
import {plugins} from '../gulp-config/plugins.js'

export const taskSvg = () => {
  return app.gulp.src(dir.svg.src)
    .pipe(plugins.changed(dir.svg.build))
    .pipe(plugins.svgMin({
      plugins: [
        {
          name: 'preset-default',
          params: {
            overrides: {
              cleanupIDs: false,
            }
          },
        },
        {cleanupIDs: false}
      ]
    }))
    .pipe(app.gulp.dest(dir.svg.build))
}