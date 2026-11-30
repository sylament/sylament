import { Controller } from "@hotwired/stimulus";
import {
  callSchemaComponentMethod,
  NoLiveHostError,
  resolveLiveHost,
  uploadSchemaComponentFile
} from "@sylament/support";
import Cropper from "cropperjs";
import * as FilePond from "filepond";
import FilePondPluginFileValidateSize from "filepond-plugin-file-validate-size";
import FilePondPluginFileValidateType from "filepond-plugin-file-validate-type";
import FilePondPluginImageCrop from "filepond-plugin-image-crop";
import FilePondPluginImageEdit from "filepond-plugin-image-edit";
import FilePondPluginImageExifOrientation from "filepond-plugin-image-exif-orientation";
import FilePondPluginImagePreview from "filepond-plugin-image-preview";
import FilePondPluginImageResize from "filepond-plugin-image-resize";
import FilePondPluginImageTransform from "filepond-plugin-image-transform";
FilePond.registerPlugin(
  FilePondPluginFileValidateSize,
  FilePondPluginFileValidateType,
  FilePondPluginImageCrop,
  FilePondPluginImageEdit,
  FilePondPluginImageExifOrientation,
  FilePondPluginImagePreview,
  FilePondPluginImageResize,
  FilePondPluginImageTransform
);
let initialized = false;
const MAX_FILES_WARNING = "Max files";
const NAME_TOKEN = "__NAME__";
const TEMPORARY_TOKEN_PREFIX = "sylament-file:";
const AVATAR_PANEL_LAYOUT = "compact circle";
const PREVIEWABLE_TYPE = /^(audio|image|video)\//;
const ENCODED_EXTENSIONS = {
  "image/jpeg": "jpg",
  "image/png": "png",
  "image/webp": "webp"
};
const EXTENSION_TYPES = {
  jpeg: "image/jpeg",
  jpg: "image/jpeg",
  png: "image/png",
  webp: "image/webp"
};
const INIT_FILE_EVENT = "initfile";
class file_upload_controller_default extends Controller {
  static targets = [
    "pond",
    "input",
    "error",
    "editor",
    "editorImage",
    "editorField",
    "editorRatio"
  ];
  static values = {
    key: String,
    statePath: String,
    state: Object,
    uploadedFiles: Object,
    multiple: Boolean,
    disabled: Boolean,
    deletable: Boolean,
    reorderable: Boolean,
    pasteable: Boolean,
    previewable: Boolean,
    downloadable: Boolean,
    openable: Boolean,
    avatar: Boolean,
    appendFiles: Boolean,
    acceptedFileTypes: Array,
    maxFileSize: Number,
    minSize: String,
    maxFiles: Number,
    maxFilesMessage: String,
    maxParallelUploads: Number,
    mimeTypeMap: Object,
    imageCropAspectRatio: String,
    imageResizeMode: String,
    imageResizeTargetWidth: String,
    imageResizeTargetHeight: String,
    imageResizeUpscale: { type: Boolean, default: true },
    orientImagesFromExif: { type: Boolean, default: true },
    transformImages: Boolean,
    placeholder: String,
    imagePreviewHeight: String,
    itemPanelAspectRatio: String,
    panelAspectRatio: String,
    panelLayout: String,
    loadingIndicatorPosition: String,
    removeUploadedFileButtonPosition: String,
    uploadButtonPosition: String,
    uploadProgressIndicatorPosition: String,
    imageEditor: Boolean,
    imageEditorExplicitlyEnabled: Boolean,
    circleCropper: Boolean,
    imageEditorMode: { type: Number, default: 1 },
    imageEditorEmptyFillColor: String,
    imageEditorViewportWidth: Number,
    imageEditorViewportHeight: Number,
    automaticallyOpenImageEditorForAspectRatio: Number,
    editableSvgs: { type: Boolean, default: true },
    confirmSvgEditing: Boolean,
    downloadActionLabel: String,
    openActionLabel: String,
    confirmSvgEditingMessage: String,
    disabledSvgEditingMessage: String,
    uploadErrorMessage: String,
    removeErrorMessage: String,
    loadErrorMessage: String,
    reorderErrorMessage: String,
    typeUndetectedMessage: String,
    accessibility: Object
  };
  #generation = 0;
  #host = null;
  #pond = null;
  /** The `<input>` FilePond replaced — `destroy()` takes it, and the target is gone until then. */
  #input = null;
  /** A pond file's source (its url, or its file key when it has none) → the state's file key. */
  #sourceIndex = /* @__PURE__ */ new Map();
  #activeUploads = 0;
  #lastState = null;
  #cancelled = /* @__PURE__ */ new Set();
  #resizeObserver = null;
  #intersectionObserver = null;
  #initializing = false;
  #editor = null;
  #editingFile = null;
  #editorOpenedForAspectRatio = false;
  /** The name of the file the editor is re-adding — non-null only until that item starts processing. */
  #editorSwapName = null;
  connect() {
    const generation = ++this.#generation;
    this.#observeVisibility();
    resolveLiveHost(this.element).then(
      (host) => {
        if (generation !== this.#generation) {
          return;
        }
        this.#host = host;
        this.#init();
      },
      (error) => {
        if (error instanceof NoLiveHostError) {
          if (generation === this.#generation) {
            this.disconnect();
          }
          return;
        }
        this.#showError(this.uploadErrorMessageValue);
      }
    );
  }
  disconnect() {
    this.#generation++;
    this.#resizeObserver?.disconnect();
    this.#intersectionObserver?.disconnect();
    this.#resizeObserver = null;
    this.#intersectionObserver = null;
    const input = this.#input;
    this.#destroyEditor();
    if (this.#pond !== null && input !== null) {
      FilePond.destroy(input);
    }
    this.#pond = null;
    this.#input = null;
    this.#host = null;
    this.#lastState = null;
    this.#sourceIndex.clear();
    this.#cancelled.clear();
    this.#activeUploads = 0;
    this.#editorSwapName = null;
    this.#editingFile = null;
    this.#editorOpenedForAspectRatio = false;
  }
  stateValueChanged() {
    this.#reconcile();
  }
  uploadedFilesValueChanged() {
    this.#reconcile();
  }
  disabledValueChanged() {
    this.#pond?.setOptions({ disabled: this.disabledValue });
  }
  accessibilityValueChanged() {
    this.#applyAccessibility();
  }
  editorSetDragMode({ params }) {
    this.#editor?.setDragMode(params.mode);
  }
  editorZoom({ params }) {
    this.#editor?.zoom(params.ratio);
  }
  editorZoomTo({ params }) {
    this.#editor?.zoomTo(params.ratio);
  }
  editorMove({ params }) {
    this.#editor?.move(params.x, params.y);
  }
  editorRotate({ params }) {
    this.#editor?.rotate(params.degrees);
  }
  editorFlip({ params }) {
    const editor = this.#editor;
    if (editor === null) {
      return;
    }
    const data = editor.getData();
    if (params.axis === "x") {
      editor.scaleX(-data.scaleX || -1);
    } else {
      editor.scaleY(-data.scaleY || -1);
    }
  }
  editorReset() {
    this.#editor?.reset();
  }
  editorSetAspectRatio({
    params
  }) {
    this.#editor?.setAspectRatio(Number(params.ratio));
    for (const button of this.editorRatioTargets) {
      button.classList.toggle(
        "sy-active",
        button.getAttribute("data-sylament--forms--file-upload-label-param") === String(params.label)
      );
    }
  }
  editorApplyField(event) {
    const editor = this.#editor;
    if (event instanceof KeyboardEvent) {
      if (event.key !== "Enter") {
        return;
      }
      event.preventDefault();
    }
    if (editor === null || !(event.currentTarget instanceof HTMLInputElement)) {
      return;
    }
    const value = Number(event.currentTarget.value);
    if (event.params.field === "rotation") {
      editor.rotateTo(value);
    } else {
      editor.setData({ ...editor.getData(true), [event.params.field]: value });
    }
  }
  editorSave() {
    this.#saveEditor();
  }
  editorCancel(event) {
    if (event.type === "cancel") {
      event.preventDefault();
    }
    this.#closeEditor();
  }
  #isHidden() {
    return this.element.offsetParent === null || getComputedStyle(this.element).visibility === "hidden";
  }
  /**
   * Builds the pond as soon as the element has a box, and once it has one, wakes FilePond's own
   * render loop with the `visibilitychange` it listens for.
   */
  #observeVisibility() {
    const onVisible = () => {
      if (this.#isHidden()) {
        return;
      }
      if (this.#pond === null) {
        this.#init();
      } else {
        document.dispatchEvent(new Event("visibilitychange"));
      }
    };
    this.#resizeObserver = new ResizeObserver(onVisible);
    this.#resizeObserver.observe(this.element);
    this.#intersectionObserver = new IntersectionObserver(
      (entries) => {
        if (entries[0]?.isIntersecting === true) {
          onVisible();
        }
      },
      { threshold: 0 }
    );
    this.#intersectionObserver.observe(this.element);
  }
  #init() {
    if (this.#pond !== null || this.#initializing || !this.hasInputTarget || this.#isHidden()) {
      return;
    }
    try {
      this.#initializing = true;
      const input = this.inputTarget;
      if (!initialized) {
        initialized = true;
        this.dispatch("file-upload-init", {
          prefix: "sy",
          detail: { FilePond }
        });
      }
      const options = this.#options();
      this.dispatch("file-upload-pre-connect", {
        prefix: "sy",
        detail: { options }
      });
      const pond = FilePond.create(input, options);
      this.dispatch("file-upload-connect", {
        prefix: "sy",
        detail: { instance: pond }
      });
      this.#input = input;
      this.#pond = pond;
      this.#lastState = JSON.stringify(this.stateValue);
      this.#registerEvents(pond);
    } finally {
      this.#initializing = false;
    }
  }
  #options() {
    return {
      allowMultiple: this.multipleValue,
      allowPaste: this.pasteableValue,
      allowRemove: this.deletableValue,
      allowReorder: this.reorderableValue,
      allowImagePreview: this.previewableValue,
      allowImageExifOrientation: this.orientImagesFromExifValue,
      allowImageTransform: this.transformImagesValue,
      imageTransformOutputStripImageHead: false,
      allowImageEdit: this.imageEditorExplicitlyEnabledValue,
      imageEditEditor: {
        open: (file) => this.#loadEditor(file),
        onconfirm: () => {
        },
        oncancel: () => this.#closeEditor(),
        onclose: () => this.#closeEditor()
      },
      beforeAddFile: (item) => this.#beforeAddFile(item),
      oninit: () => this.#applyAccessibility(),
      ...this.hasImageCropAspectRatioValue ? { imageCropAspectRatio: this.imageCropAspectRatioValue } : {},
      ...this.hasImageResizeModeValue ? { imageResizeMode: this.imageResizeModeValue } : {},
      // The resize targets are Type.INT options parsing a numeric string — the maxFileSize precedent.
      ...this.hasImageResizeTargetWidthValue ? { imageResizeTargetWidth: Number.parseInt(this.imageResizeTargetWidthValue, 10) } : {},
      ...this.hasImageResizeTargetHeightValue ? { imageResizeTargetHeight: Number.parseInt(this.imageResizeTargetHeightValue, 10) } : {},
      imageResizeUpscale: this.imageResizeUpscaleValue,
      credits: false,
      disabled: this.disabledValue,
      files: this.#buildFiles(),
      itemInsertLocation: this.appendFilesValue ? "after" : "before",
      maxFiles: this.hasMaxFilesValue ? this.maxFilesValue : null,
      // The size options are Type.INT and parse a numeric string; the shipped types say `string`.
      maxFileSize: this.hasMaxFileSizeValue ? String(this.maxFileSizeValue) : null,
      styleButtonProcessItemPosition: this.uploadButtonPositionValue,
      styleButtonRemoveItemPosition: this.removeUploadedFileButtonPositionValue,
      styleItemPanelAspectRatio: this.hasItemPanelAspectRatioValue ? this.itemPanelAspectRatioValue : null,
      styleLoadIndicatorPosition: this.loadingIndicatorPositionValue,
      stylePanelAspectRatio: this.hasPanelAspectRatioValue ? this.panelAspectRatioValue : null,
      stylePanelLayout: this.panelLayoutValue,
      styleProgressIndicatorPosition: this.uploadProgressIndicatorPositionValue,
      fileValidateTypeDetectType: (file, detectedType) => this.#detectType(file, detectedType),
      server: {
        load: (source, load, error) => this.#load(source, load, error),
        process: (_fieldName, file, _metadata, load, error, progress, abort) => this.#process(file, load, error, progress, abort),
        revert: (fileKey, load, error) => this.#revert(String(fileKey), load, error),
        remove: (source, load, error) => this.#remove(source, load, error)
      },
      ...this.hasAcceptedFileTypesValue ? { acceptedFileTypes: [...this.acceptedFileTypesValue] } : {},
      ...this.hasMinSizeValue ? { minFileSize: this.minSizeValue } : {},
      ...this.hasImagePreviewHeightValue ? { imagePreviewHeight: Number.parseInt(this.imagePreviewHeightValue, 10) } : {},
      // FilePond's own label and parallel-upload default only survive when the key is absent.
      ...this.hasPlaceholderValue ? { labelIdle: this.placeholderValue } : {},
      ...this.hasMaxParallelUploadsValue ? { maxParallelUploads: this.maxParallelUploadsValue } : {}
    };
  }
  /** The field's description and invalid state onto the browse input FilePond builds in place of the field's own, and the description onto its Browse action. */
  #applyAccessibility() {
    const describedBy = this.#accessibilityAttribute("aria-describedby");
    const browser = this.element.querySelector(".filepond--browser");
    setOrRemoveAttribute(browser, "aria-describedby", describedBy);
    setOrRemoveAttribute(browser, "aria-invalid", this.#accessibilityAttribute("aria-invalid"));
    setOrRemoveAttribute(
      this.element.querySelector(".filepond--label-action"),
      "aria-describedby",
      describedBy
    );
  }
  #accessibilityAttribute(name) {
    const value = this.accessibilityValue[name];
    return typeof value === "string" && value !== "" ? value : null;
  }
  /** The server's `uploadedFiles` payload as FilePond's initial-file list, newest first unless appending. */
  #buildFiles() {
    this.#sourceIndex.clear();
    const files = [];
    for (const [fileKey, entry] of Object.entries(this.uploadedFilesValue)) {
      if (entry === null) {
        continue;
      }
      const url = entry.url ?? null;
      const source = url ?? fileKey;
      this.#sourceIndex.set(source, fileKey);
      const preview = url !== null && this.previewableValue && typeof entry.type === "string" && PREVIEWABLE_TYPE.test(entry.type);
      files.push({
        source,
        options: {
          type: "local",
          metadata: {
            fileKey,
            openableUrl: entry.openableUrl,
            downloadableUrl: entry.downloadableUrl
          },
          // A mock file skips the fetch, at the cost of the preview the plugin can only build from a real one.
          ...preview ? {} : { file: { name: entry.name, size: entry.size, type: entry.type ?? void 0 } }
        }
      });
    }
    return this.appendFilesValue ? files : files.reverse();
  }
  /** The morph's twin of Filament's `$watch('state')`: rebuild the list only for a settled, changed, token-free state. */
  #reconcile() {
    const pond = this.#pond;
    if (pond === null || this.#activeUploads > 0 || this.#editorSwapName !== null) {
      return;
    }
    const state = this.stateValue;
    if (Object.values(state).some(
      (value) => typeof value === "string" && value.startsWith(TEMPORARY_TOKEN_PREFIX)
    )) {
      this.#lastState = null;
      return;
    }
    const json = JSON.stringify(state);
    if (json === this.#lastState) {
      return;
    }
    this.#lastState = json;
    pond.files = this.#buildFiles();
  }
  #detectType(file, detectedType) {
    const extension = file.name.split(".").pop()?.toLowerCase() ?? "";
    const mimeType = this.mimeTypeMapValue[extension] || detectedType;
    return mimeType === "" ? Promise.reject(
      new Error(this.typeUndetectedMessageValue.replace(NAME_TOKEN, () => file.name))
    ) : Promise.resolve(mimeType);
  }
  /** An image off the configured ratio never enters the pond — it opens the editor instead. */
  async #beforeAddFile(item) {
    if (!this.hasAutomaticallyOpenImageEditorForAspectRatioValue) {
      return true;
    }
    const file = item.file;
    if (!(file instanceof File) || !file.type.startsWith("image/")) {
      return true;
    }
    if (await this.#checkImageAspectRatio(file)) {
      return true;
    }
    this.#editorOpenedForAspectRatio = true;
    this.#loadEditor(file);
    return false;
  }
  /** A file that will not decode resolves `true`, so it is added unedited rather than lost. */
  #checkImageAspectRatio(file) {
    return new Promise((resolve) => {
      const image = new Image();
      const objectUrl = URL.createObjectURL(file);
      image.onload = () => {
        URL.revokeObjectURL(objectUrl);
        resolve(
          Math.abs(
            image.width / image.height - this.automaticallyOpenImageEditorForAspectRatioValue
          ) <= 0.01
        );
      };
      image.onerror = () => {
        URL.revokeObjectURL(objectUrl);
        resolve(true);
      };
      image.src = objectUrl;
    });
  }
  #loadEditor(file) {
    if (this.disabledValue || !this.imageEditorValue || !this.hasEditorTarget) {
      return;
    }
    const isSvg = file.type === "image/svg+xml";
    if (isSvg && !this.editableSvgsValue) {
      window.alert(this.disabledSvgEditingMessageValue);
      return;
    }
    if (isSvg && this.confirmSvgEditingValue && !window.confirm(this.confirmSvgEditingMessageValue)) {
      return;
    }
    this.#fixImageDimensions(file, (editingFile) => {
      this.#editingFile = editingFile;
      this.#initEditor();
      const reader = new FileReader();
      reader.onload = () => {
        const result = reader.result;
        if (typeof result === "string") {
          requestAnimationFrame(() => this.#editor?.replace(result));
        }
      };
      reader.readAsDataURL(editingFile);
    });
  }
  /** An SVG sized only by its viewBox has no intrinsic size for Cropper to measure, so one is written on. */
  #fixImageDimensions(file, callback) {
    if (file.type !== "image/svg+xml") {
      callback(file);
      return;
    }
    const reader = new FileReader();
    reader.onload = () => {
      const source = typeof reader.result === "string" ? reader.result : "";
      const svg = new DOMParser().parseFromString(source, "image/svg+xml").querySelector("svg");
      const viewBoxAttribute = ["viewBox", "ViewBox", "viewbox"].find(
        (name) => svg?.hasAttribute(name)
      );
      if (svg === null || viewBoxAttribute === void 0) {
        callback(file);
        return;
      }
      const viewBox = (svg.getAttribute(viewBoxAttribute) ?? "").split(" ");
      if (viewBox.length !== 4) {
        callback(file);
        return;
      }
      svg.setAttribute("width", `${Number.parseFloat(viewBox[2] ?? "0")}pt`);
      svg.setAttribute("height", `${Number.parseFloat(viewBox[3] ?? "0")}pt`);
      callback(
        new File(
          [new Blob([new XMLSerializer().serializeToString(svg)], { type: "image/svg+xml" })],
          file.name,
          {
            type: "image/svg+xml"
          }
        )
      );
    };
    reader.readAsText(file);
  }
  #initEditor() {
    const dialog = this.editorTarget;
    if (!dialog.open) {
      dialog.showModal();
      dialog.addEventListener("close", () => this.#closeEditor(), { once: true });
    }
    this.#destroyEditor();
    const options = {
      aspectRatio: this.hasAutomaticallyOpenImageEditorForAspectRatioValue ? this.automaticallyOpenImageEditorForAspectRatioValue : this.#viewportRatio(),
      autoCropArea: 1,
      center: true,
      cropBoxResizable: true,
      guides: true,
      highlight: true,
      responsive: true,
      toggleDragModeOnDblclick: true,
      viewMode: this.imageEditorModeValue,
      wheelZoomRatio: 0.02
    };
    if (this.imageEditorExplicitlyEnabledValue) {
      options.crop = (event) => {
        this.#fieldInput("x").value = String(Math.round(event.detail.x));
        this.#fieldInput("y").value = String(Math.round(event.detail.y));
        this.#fieldInput("width").value = String(Math.round(event.detail.width));
        this.#fieldInput("height").value = String(Math.round(event.detail.height));
        this.#fieldInput("rotation").value = String(event.detail.rotate);
      };
    }
    this.#editor = new Cropper(this.editorImageTarget, options);
  }
  /** Filament's fallback ratio is the viewport quotient; null over null is NaN, which Cropper reads as free. */
  #viewportRatio() {
    return this.hasImageEditorViewportWidthValue && this.hasImageEditorViewportHeightValue ? this.imageEditorViewportWidthValue / this.imageEditorViewportHeightValue : Number.NaN;
  }
  #fieldInput(field) {
    const input = this.editorFieldTargets.find(
      (candidate) => candidate.getAttribute("data-sylament--forms--file-upload-field-param") === field
    );
    if (input === void 0) {
      throw new Error(`The editor renders no ${field} input.`);
    }
    return input;
  }
  #closeEditor() {
    if (this.#editorOpenedForAspectRatio) {
      const item = this.#editingItem();
      if (item !== void 0) {
        this.#pond?.removeFile(item.id, { revert: true });
      }
      this.#editorOpenedForAspectRatio = false;
    }
    this.#editingFile = null;
    this.#destroyEditor();
    if (this.hasEditorTarget && this.editorTarget.open) {
      this.editorTarget.close();
    }
    for (const button of this.editorRatioTargets) {
      button.classList.remove("sy-active");
    }
  }
  #destroyEditor() {
    this.#editor?.destroy();
    this.#editor = null;
  }
  #editingItem() {
    const name = this.#editingFile?.name;
    return name === void 0 ? void 0 : this.#pond?.getFiles().find((file) => file.filename === name);
  }
  #getRoundedCanvas(source) {
    const canvas = document.createElement("canvas");
    canvas.width = source.width;
    canvas.height = source.height;
    const context = canvas.getContext("2d");
    if (context === null) {
      return source;
    }
    context.imageSmoothingEnabled = true;
    context.drawImage(source, 0, 0, source.width, source.height);
    context.globalCompositeOperation = "destination-in";
    context.beginPath();
    context.ellipse(
      source.width / 2,
      source.height / 2,
      source.width / 2,
      source.height / 2,
      0,
      0,
      2 * Math.PI
    );
    context.fill();
    return canvas;
  }
  #saveEditor() {
    const editor = this.#editor;
    const editingFile = this.#editingFile;
    if (this.disabledValue || !this.imageEditorValue || editor === null || editingFile === null) {
      return;
    }
    this.#editorOpenedForAspectRatio = false;
    let canvas = editor.getCroppedCanvas({
      fillColor: this.hasImageEditorEmptyFillColorValue ? this.imageEditorEmptyFillColorValue : "transparent",
      height: this.hasImageResizeTargetHeightValue ? Number.parseInt(this.imageResizeTargetHeightValue, 10) : void 0,
      imageSmoothingEnabled: true,
      imageSmoothingQuality: "high",
      width: this.hasImageResizeTargetWidthValue ? Number.parseInt(this.imageResizeTargetWidthValue, 10) : void 0
    });
    if (this.circleCropperValue) {
      canvas = this.#getRoundedCanvas(canvas);
    }
    const outputType = this.circleCropperValue || editingFile.type === "image/svg+xml" ? "image/png" : editingFile.type;
    canvas.toBlob((blob) => {
      if (blob === null) {
        this.#closeEditor();
        return;
      }
      const pond = this.#pond;
      if (pond === null) {
        this.#closeEditor();
        return;
      }
      const type = blob.type || outputType;
      const item = this.#editingItem();
      const name = versionedName(editingFile.name, type);
      this.#editorSwapName = name;
      if (item !== void 0) {
        pond.removeFile(item.id, { revert: true });
      }
      pond.addFile(new File([blob], name, { type, lastModified: Date.now() })).then(() => this.#closeEditor()).catch(() => {
        this.#editorSwapName = null;
        this.#closeEditor();
      });
    }, outputType);
  }
  /** Filament resolves a failed fetch as an empty blob; a stored file that will not load is an error here. */
  #load(source, load, error) {
    void (async () => {
      try {
        const response = await fetch(String(source), { cache: "no-store" });
        if (!response.ok) {
          error(this.loadErrorMessageValue);
          return;
        }
        load(await response.blob());
      } catch {
        error(this.loadErrorMessageValue);
      }
    })();
  }
  /**
   * One live round trip per file, with the file key minted here so the queue, the multipart part
   * name and the state entry all agree. There is no byte progress to report over a live action, so
   * the indicator is indeterminate, and an abort can only be honoured once the request settles.
   * The transform plugin hands back a named `Blob` rather than a `File`, so it is wrapped before
   * the seam, which attaches the upload through a `DataTransfer` and takes nothing else.
   */
  #process(file, load, error, progress, abort) {
    this.#editorSwapName = null;
    const host = this.#host;
    const fileKey = crypto.randomUUID();
    if (host === null) {
      error(this.uploadErrorMessageValue);
      return { abort: () => {
      } };
    }
    const upload = file instanceof File ? file : new File([file], file.name, { type: file.type, lastModified: file.lastModified });
    this.#activeUploads++;
    progress(false, 0, 0);
    void uploadSchemaComponentFile(host, this.keyValue, fileKey, upload).then(
      (result) => {
        this.#activeUploads--;
        if (this.#cancelled.delete(fileKey)) {
          callSchemaComponentMethod(host, this.keyValue, "removeUploadedFile", {
            fileKey
          }).catch(() => this.#showError(this.removeErrorMessageValue));
          abort();
          return;
        }
        const parsed = parseUploadResult(result, this.uploadErrorMessageValue);
        if (parsed.ok) {
          load(fileKey);
        } else {
          error(parsed.message);
        }
      },
      () => {
        this.#activeUploads--;
        if (this.#cancelled.delete(fileKey)) {
          abort();
          return;
        }
        error(this.uploadErrorMessageValue);
      }
    );
    return {
      abort: () => {
        this.#cancelled.add(fileKey);
      }
    };
  }
  #revert(fileKey, load, error) {
    const host = this.#host;
    if (host === null) {
      error(this.removeErrorMessageValue);
      return;
    }
    void callSchemaComponentMethod(host, this.keyValue, "removeUploadedFile", { fileKey }).then(
      () => load(),
      () => error(this.removeErrorMessageValue)
    );
  }
  #remove(source, load, error) {
    const host = this.#host;
    const fileKey = this.#sourceIndex.get(String(source));
    if (fileKey === void 0) {
      load();
      return;
    }
    if (host === null) {
      error(this.removeErrorMessageValue);
      return;
    }
    void callSchemaComponentMethod(host, this.keyValue, "deleteUploadedFile", { fileKey }).then(
      () => load(),
      () => error(this.removeErrorMessageValue)
    );
  }
  #registerEvents(pond) {
    pond.on("reorderfiles", (files) => this.#onReorder(files));
    pond.on(INIT_FILE_EVENT, (file) => this.#onInitFile(file));
    pond.on("addfilestart", () => this.#clearError());
    pond.on("removefile", (_error, file) => {
      this.#clearError();
      if (this.#activeUploads === 0 && file.filename === this.#editorSwapName) {
        this.#editorSwapName = null;
      }
    });
    pond.on("warning", (warning) => {
      if (isRecord(warning) && warning.body === MAX_FILES_WARNING && this.hasMaxFilesMessageValue) {
        this.#showError(this.maxFilesMessageValue);
      }
    });
    if (this.panelLayoutValue === AVATAR_PANEL_LAYOUT) {
      pond.on("error", (error) => {
        const message = errorMessage(error);
        if (message !== "") {
          this.#showError(message);
        }
      });
    }
  }
  #onReorder(files) {
    const host = this.#host;
    if (host === null) {
      return;
    }
    const fileKeys = [];
    for (const file of files) {
      const fileKey = file.source instanceof File ? file.serverId : this.#sourceIndex.get(String(file.source)) ?? null;
      if (fileKey !== null && fileKey !== "") {
        fileKeys.push(fileKey);
      }
    }
    callSchemaComponentMethod(host, this.keyValue, "reorderUploadedFiles", {
      fileKeys: this.appendFilesValue ? fileKeys : fileKeys.reverse()
    }).catch(() => {
      this.#lastState = null;
      this.#showError(this.reorderErrorMessageValue);
    });
  }
  #onInitFile(file) {
    if (this.avatarValue || file.origin !== FilePond.FileOrigin.LOCAL) {
      return;
    }
    const info = document.getElementById(`filepond--item-${file.id}`)?.querySelector(".filepond--file-info-main");
    if (info === null || info === void 0) {
      return;
    }
    if (this.downloadableValue) {
      const anchor = this.#downloadLink(file);
      if (anchor !== null) {
        info.prepend(anchor);
      }
    }
    if (this.openableValue) {
      const anchor = this.#openLink(file);
      if (anchor !== null) {
        info.prepend(anchor);
      }
    }
  }
  #downloadLink(file) {
    const url = urlFor(file, "downloadableUrl");
    if (url === null) {
      return null;
    }
    const anchor = anchorFor(url, "download", this.downloadActionLabelValue);
    anchor.download = file.file.name;
    return anchor;
  }
  #openLink(file) {
    const url = urlFor(file, "openableUrl");
    if (url === null) {
      return null;
    }
    const anchor = anchorFor(url, "open", this.openActionLabelValue);
    anchor.target = "_blank";
    anchor.rel = "noopener noreferrer";
    return anchor;
  }
  #showError(message) {
    if (!this.hasErrorTarget) {
      return;
    }
    this.errorTarget.textContent = message;
    this.errorTarget.hidden = false;
  }
  #clearError() {
    if (!this.hasErrorTarget) {
      return;
    }
    this.errorTarget.textContent = "";
    this.errorTarget.hidden = true;
  }
}
function parseUploadResult(result, fallback) {
  if (!isRecord(result)) {
    return { ok: false, message: fallback };
  }
  if (result.ok === true) {
    return { ok: true };
  }
  return {
    ok: false,
    message: typeof result.message === "string" ? result.message : fallback
  };
}
function errorMessage(error) {
  if (!isRecord(error)) {
    return "";
  }
  return [error.main, error.sub].filter((part) => typeof part === "string" && part !== "").join(": ").replace("Expects  or", "Expects");
}
function versionedName(name, type) {
  const dot = name.lastIndexOf(".");
  let base = dot === -1 ? name : name.slice(0, dot);
  const original = dot === -1 ? "" : name.slice(dot + 1);
  const extension = EXTENSION_TYPES[original.toLowerCase()] === type ? original : ENCODED_EXTENSIONS[type] ?? original;
  const version = /-v(\d+)/;
  base = version.test(base) ? base.replace(version, (_match, number) => `-v${Number(number) + 1}`) : `${base}-v1`;
  return extension === "" ? base : `${base}.${extension}`;
}
function urlFor(file, key) {
  const url = file.getMetadata(key);
  if (typeof url === "string" && url !== "") {
    return url;
  }
  const fileKey = file.getMetadata("fileKey");
  return typeof file.source === "string" && file.source !== "" && file.source !== fileKey ? file.source : null;
}
function anchorFor(url, action, label) {
  const anchor = document.createElement("a");
  anchor.className = `sy-fo-file-upload-${action}-action`;
  anchor.href = url;
  anchor.setAttribute("aria-label", label);
  anchor.title = label;
  const icon = document.createElement("span");
  icon.className = `sy-fo-file-upload-${action}-icon`;
  icon.setAttribute("aria-hidden", "true");
  anchor.append(icon);
  return anchor;
}
function setOrRemoveAttribute(element, name, value) {
  if (value === null) {
    element?.removeAttribute(name);
  } else {
    element?.setAttribute(name, value);
  }
}
function isRecord(value) {
  return typeof value === "object" && value !== null;
}
export {
  file_upload_controller_default as default
};
//# sourceMappingURL=file_upload_controller.js.map
