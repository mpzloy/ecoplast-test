import browserSync from 'browser-sync'
import gulpIf from 'gulp-if'
import svgMin from 'gulp-svgmin'
import changed from 'gulp-changed'

export const plugins = {
  gulpIf,
  changed,
  svgMin,
  browserSync
}