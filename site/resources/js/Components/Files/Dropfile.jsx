import { useEffect, useRef, useState } from "react";
import { FaUpload, FaRegFileImage, FaRegFile } from "react-icons/fa";
import { BsX } from "react-icons/bs";
import Swal from "sweetalert2";

const Toast = Swal.mixin({
  toast: true,
  position: "top-end",
  showConfirmButton: false,
  timer: 3000,
  timerProgressBar: true,
  didOpen: (toast) => {
    toast.onmouseenter = Swal.stopTimer;
    toast.onmouseleave = Swal.resumeTimer;
  }
});

export default function Dropfile ({
  uploadedFiles,
  onUpload,
  onDelete,
  count,
  formats
}) {
  const dropContainer = useRef(null)
  const fileRef = useRef(null);
  const [dragging, setDragging] = useState(false);

  function handleDrop(e, type) {
    let files;
    
    if (type === "inputFile") {
      files = [...e.target.files];
      // Permite escolher de novo uma foto que acabou de ser removida.
      e.target.value = '';
    } else {
      e.preventDefault();
      e.stopPropagation();
      setDragging(false);
      files = [...e.dataTransfer.files];
    }

    const allFilesValid = files.every((file) => {
      return formats.some((format) => file.type.endsWith(`/${format}`));
    });
    
    if (uploadedFiles.length + files.length > count) {
      showAlert(
        "warning",
        "Limite de arquivos",
        `Envie no máximo ${count} fotos por vez`
      );
      return;
    }
    
    if (!allFilesValid) {
      showAlert(
        "warning",
        "Arquivo inválido",
        `Formato não aceito. Envie apenas ${formats
          .join(", ")
          .toUpperCase()}`
      );
      return;
    }

    if (files && files.length) {
      onUpload(files);
      Toast.fire({
        icon: "success",
        title: files.length > 1 ? "Fotos adicionadas. Salve para enviar." : "Foto adicionada. Salve para enviar."
      });
    }
  }

  useEffect(() => {
    
    function handleDragOver(e) {
      e.preventDefault();
      e.stopPropagation();
      setDragging(true);
    }

    function handleDragLeave(e) {
      e.preventDefault();
      e.stopPropagation();
      setDragging(false);
    }

    dropContainer.current.addEventListener("dragover", handleDragOver);
    dropContainer.current.addEventListener("drop", handleDrop);
    dropContainer.current.addEventListener("dragleave", handleDragLeave);

    return () => {
      if (dropContainer.current) {
        dropContainer.current.removeEventListener("dragover", handleDragOver);
        dropContainer.current.removeEventListener("drop", handleDrop);
        dropContainer.current.removeEventListener("dragleave", handleDragLeave);
      }
    };
  }, [uploadedFiles]);

  function showAlert(icon, title, text) {
    Swal.fire({
      icon: icon,
      title: title,
      text: text,
      showConfirmButton: false,
      width: 500,
      timer: 1500
    });
  }

  function showImage(file) {
    const url = URL.createObjectURL(file);
    Swal.fire({
      imageUrl: url,
      imageAlt: file.name,
      didDestroy: () => URL.revokeObjectURL(url),
      closeButtonAriaLabel: "Fechar",
      showCloseButton: true,
      showConfirmButton: false,
      width: 450
    });
  }

  return (
    <>
      <div
        className={`${
          dragging
            ? "border border-[#2B92EC] bg-[#EDF2FF]"
            : "border-dashed border-[#e0e0e0]"
        } flex items-center justify-center mx-auto text-center border-2 rounded-md mt-4 py-5`}
        ref={dropContainer}
        >
        <div className="flex-1 flex flex-col">
          <div className="mx-auto text-gray-400 mb-2">
            <FaUpload size={18} />
          </div>
          <div className="text-[12px] font-normal text-gray-500">
            <input
              className="opacity-0 hidden"
              type="file"
              multiple
              accept="image/*"
              ref={fileRef}
              onChange={(e) => handleDrop(e, "inputFile")}
            />
            <button
              type="button"
              className="min-h-11 px-1 text-[#4070f4]"
              onClick={() => {
                fileRef.current.click();
              }}
            >
              Escolha as fotos
            </button>{" "}
            ou arraste para cá
          </div>
          <div className="text-[10px] font-normal text-gray-500">
            JPG ou PNG, até 10 MB cada
          </div>
        </div>
      </div>

      {uploadedFiles.length > 0 && (
        <div className="mt-4 grid grid-cols-2 gap-y-4 gap-x-4">
          {uploadedFiles.map((img, index) => (
            <div key={index} className="w-full px-3 py-3.5 rounded-md bg-slate-200 space-y-3">
              <div className="flex justify-between">
                <div className="w-[70%] flex justify-start items-center space-x-2">
                  <button
                    type="button"
                    aria-label={`Ver ${img.name}`}
                    className="text-[#5E62FF] text-[37px]"
                    onClick={() => showImage(img)}
                  >
                    {img.type.match(/image.*/i) ? (
                      <FaRegFileImage />
                    ) : (
                      <FaRegFile />
                    )}
                  </button>
                  <div className="min-w-0 space-y-1">
                    <div className="truncate text-xs font-medium text-gray-500">
                      {img.name}
                    </div>
                    <div className="text-[10px] font-medium text-gray-400">{`${Math.floor(
                      img.size / 1024
                    )} KB`}</div>
                  </div>
                </div>
                <div className="flex-1 flex justify-end">
                  <div className="space-y-1">
                    <button
                      type="button"
                      aria-label={`Tirar ${img.name}`}
                      className="flex h-11 w-11 items-center justify-end text-[22px] text-gray-500"
                      onClick={() => onDelete(index)}
                    >
                      <BsX />
                    </button>
                    <div className="text-[10px] font-medium text-gray-400">
                      Pronta
                    </div>
                  </div>
                </div>
              </div>
            </div>
          ))}
        </div>
      )}
    </>
  );
}