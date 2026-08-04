import {deleteSync} from 'del';
import {config} from "../gulp-config/config.js";

export const taskClear = async () => {
  return deleteSync([
    config.build
  ],{force: true})
}