/* eslint-disable */
import { Mark } from 'tiptap';
import { unsupportedMark, unsupportedNodeAttribute } from '@atlaskit/adf-schema';

/*
 * adf-schema >= 9 lists these two marks in most node specs ("unsupportedMark unsupportedNodeAttribute"),
 * so ProseMirror refuses to build the schema unless they are registered. They are never applied by the editor.
 */
export class UnsupportedMark extends Mark {
    get name() {
        return 'unsupportedMark';
    }

    get schema() {
        return unsupportedMark;
    }
}

export class UnsupportedNodeAttribute extends Mark {
    get name() {
        return 'unsupportedNodeAttribute';
    }

    get schema() {
        return unsupportedNodeAttribute;
    }
}
