import type { Component } from "@symfony/ux-live-component";
/**
 * Call an `#[Exposed]` on the schema component `componentKey` names, through
 * the host's `callSchemaComponentMethod` live action, and resolve with the result the host hands
 * back in the `sy:schema-component-method-result` browser event.
 *
 * Results arrive in call order — a live component sends one request at a time and the server
 * dispatches its events in action order — so a FIFO per component/method pair is the whole
 * matching rule. Every pending call rejects on `response:error`, or when the action's own request
 * settled without its result event (a redirect, a non-live response).
 */
export declare function callSchemaComponentMethod(component: Component, componentKey: string, method: string, args?: Record<string, unknown>): Promise<unknown>;
/**
 * Upload one file to the schema component `componentKey` names, through the host's
 * `uploadSchemaComponentFile` live action, and resolve with the result that component's
 * `acceptUploadedFile()` answered.
 *
 * The file rides the live request as a multipart part named `sylament_upload_<fileKey>`: UX Live
 * reads it off a real `<input type="file">` handed to `component.files()`, and empties that
 * input's list after the response — a plain object would satisfy the same duck type but keep its
 * files forever, re-uploading the same bytes on every later request, so the input is a real
 * element even though it is never attached to the document.
 *
 * The file key is what tells concurrent uploads to one component apart: it keys the pending queue
 * here and rides back in the result payload, so a mixed outcome cannot resolve against the wrong
 * file. Within one key the queue is still FIFO, in action order.
 */
export declare function uploadSchemaComponentFile(component: Component, componentKey: string, fileKey: string, file: File): Promise<unknown>;
